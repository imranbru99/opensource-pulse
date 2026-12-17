<?php

declare(strict_types=1);

namespace App\Jobs\Webhooks;

use App\Domain\GitHub\Enums\SyncStatus;
use App\Domain\Repositories\Actions\RevokePrivateAccessAction;
use App\Jobs\Sync\OrchestrateRepositorySyncJob;
use App\Models\GitHubInstallation;
use App\Models\Repository;
use App\Models\SyncRun;
use App\Models\WebhookDelivery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

final class ProcessGitHubWebhookJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @param array<string, mixed> $payload */
    public function __construct(
        public readonly int $deliveryId,
        public readonly array $payload,
    ) {}

    public function handle(RevokePrivateAccessAction $revokePrivate): void
    {
        $delivery = WebhookDelivery::query()->find($this->deliveryId);
        if ($delivery === null || $delivery->status === 'processed') {
            return;
        }

        try {
            match ($delivery->event) {
                'installation' => $this->handleInstallation($delivery, $revokePrivate),
                'installation_repositories' => $this->handleInstallationRepos($delivery, $revokePrivate),
                'push', 'release', 'issues', 'pull_request', 'repository' => $this->handleRepoEvent($delivery),
                default => $delivery->forceFill(['status' => 'ignored', 'processed_at' => now()])->save(),
            };

            if ($delivery->status === 'received') {
                $delivery->forceFill(['status' => 'processed', 'processed_at' => now()])->save();
            }
        } catch (Throwable $e) {
            $delivery->forceFill([
                'status' => 'failed',
                'error_message' => substr($e->getMessage(), 0, 500),
                'processed_at' => now(),
            ])->save();

            throw $e;
        }
    }

    private function handleInstallation(WebhookDelivery $delivery, RevokePrivateAccessAction $revokePrivate): void
    {
        $instPayload = is_array($this->payload['installation'] ?? null) ? $this->payload['installation'] : [];
        $installationId = (int) ($instPayload['id'] ?? $delivery->installation_id ?? 0);
        if ($installationId <= 0) {
            return;
        }

        if ($delivery->action === 'created') {
            GitHubInstallation::query()->updateOrCreate(
                ['installation_id' => $installationId],
                [
                    'account_github_id' => (int) ($instPayload['account']['id'] ?? 0),
                    'account_login' => (string) ($instPayload['account']['login'] ?? 'unknown'),
                    'account_type' => (string) ($instPayload['account']['type'] ?? 'User'),
                    'permissions' => is_array($instPayload['permissions'] ?? null) ? $instPayload['permissions'] : [],
                    'events' => is_array($instPayload['events'] ?? null) ? $instPayload['events'] : [],
                    'suspended_at' => null,
                    'uninstalled_at' => null,
                ]
            );
        } elseif ($delivery->action === 'deleted') {
            $inst = GitHubInstallation::query()->where('installation_id', $installationId)->first();
            if ($inst !== null) {
                $inst->forceFill(['uninstalled_at' => now()])->save();
                foreach ($inst->repositories()->get() as $repo) {
                    if ($repo->isPrivate()) {
                        $revokePrivate->execute($repo, 'github_app_uninstalled');
                    } else {
                        $repo->forceFill(['github_installation_id' => null])->save();
                    }
                }
            }
        } elseif ($delivery->action === 'suspend') {
            GitHubInstallation::query()->where('installation_id', $installationId)->update(['suspended_at' => now()]);
        } elseif ($delivery->action === 'unsuspend') {
            GitHubInstallation::query()->where('installation_id', $installationId)->update(['suspended_at' => null]);
        }
    }

    private function handleInstallationRepos(WebhookDelivery $delivery, RevokePrivateAccessAction $revokePrivate): void
    {
        $installationId = (int) ($delivery->installation_id ?? 0);
        $inst = GitHubInstallation::query()->where('installation_id', $installationId)->first();
        if ($inst === null) {
            return;
        }

        foreach ((array) ($this->payload['repositories_removed'] ?? []) as $removed) {
            if (! is_array($removed) || empty($removed['id'])) {
                continue;
            }
            $repo = Repository::withPrivateAndOptedOut()->where('github_id', (int) $removed['id'])->first();
            if ($repo !== null) {
                if ($repo->isPrivate()) {
                    $revokePrivate->execute($repo, 'removed_from_github_app');
                } else {
                    $repo->forceFill(['github_installation_id' => null])->save();
                }
            }
        }
    }

    private function handleRepoEvent(WebhookDelivery $delivery): void
    {
        if ($delivery->repository_github_id === null || $delivery->installation_id === null) {
            $delivery->forceFill(['status' => 'ignored', 'processed_at' => now()])->save();

            return;
        }

        // Webhooks ONLY process repositories where the GitHub App is installed
        $repo = Repository::withPrivateAndOptedOut()
            ->where('github_id', $delivery->repository_github_id)
            ->whereNotNull('github_installation_id')
            ->first();

        if ($repo === null || $repo->is_opted_out) {
            $delivery->forceFill(['status' => 'ignored', 'processed_at' => now()])->save();

            return;
        }

        $run = SyncRun::query()->create([
            'repository_id' => $repo->id,
            'trigger_type' => 'webhook',
            'status' => SyncStatus::Queued,
            'current_stage' => 'queued',
            'progress_pct' => 0,
        ]);

        OrchestrateRepositorySyncJob::dispatch($repo->id, $run->id)->onQueue('sync');
    }
}
