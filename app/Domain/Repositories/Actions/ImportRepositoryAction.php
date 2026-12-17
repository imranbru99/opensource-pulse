<?php

declare(strict_types=1);

namespace App\Domain\Repositories\Actions;

use App\Domain\GitHub\Enums\SyncStatus;
use App\Domain\Repositories\Enums\SyncTier;
use App\Domain\Repositories\Enums\Visibility;
use App\Domain\Repositories\Services\RepositoryIdentifierParser;
use App\Jobs\Sync\OrchestrateRepositorySyncJob;
use App\Models\Repository;
use App\Models\SyncRun;
use App\Models\User;
use RuntimeException;

final class ImportRepositoryAction
{
    public function __construct(
        private readonly RepositoryIdentifierParser $parser,
    ) {}

    /**
     * Queues a repository for initial import/backfill without calling GitHub in the web request.
     *
     * @return array{repository: Repository, sync_run: SyncRun, created: bool}
     */
    public function execute(string $identifier, ?User $triggeredBy = null, bool $isPrivate = false): array
    {
        $parsed = $this->parser->parse($identifier);

        $existing = Repository::withPrivateAndOptedOut()
            ->whereRaw('LOWER(full_name) = ?', [strtolower($parsed['full_name'])])
            ->first();

        if ($existing !== null && $existing->is_opted_out) {
            throw new RuntimeException('This repository has opted out of OpenSource Pulse tracking.');
        }

        $created = false;
        if ($existing === null) {
            // Temporary negative github_id until SyncRepositoryMetadataAction resolves canonical GitHub databaseId
            $tempGithubId = (int) (abs(crc32(strtolower($parsed['full_name']))) + 9_000_000_000);
            $repository = Repository::withPrivateAndOptedOut()->create([
                'github_id' => $tempGithubId,
                'owner' => $parsed['owner'],
                'name' => $parsed['name'],
                'full_name' => $parsed['full_name'],
                'visibility' => $isPrivate ? Visibility::Private : Visibility::Public,
                'sync_tier' => SyncTier::Warm,
                'tracking_started_at' => now(),
                'last_viewed_at' => now(),
            ]);
            $created = true;
        } else {
            $repository = $existing;
        }

        $activeRun = $repository->syncRuns()
            ->whereIn('status', [SyncStatus::Queued, SyncStatus::Running, SyncStatus::PausedRateLimit])
            ->latest('id')
            ->first();

        if ($activeRun !== null) {
            return [
                'repository' => $repository,
                'sync_run' => $activeRun,
                'created' => $created,
            ];
        }

        $syncRun = SyncRun::query()->create([
            'repository_id' => $repository->id,
            'triggered_by_user_id' => $triggeredBy?->id,
            'trigger_type' => $created ? 'initial_backfill' : 'manual',
            'status' => SyncStatus::Queued,
            'current_stage' => 'queued',
            'progress_pct' => 0,
        ]);

        OrchestrateRepositorySyncJob::dispatch(
            repositoryId: $repository->id,
            syncRunId: $syncRun->id,
            requestingUserId: $triggeredBy?->id,
        )->onQueue($created ? 'backfill' : 'sync');

        return [
            'repository' => $repository,
            'sync_run' => $syncRun,
            'created' => $created,
        ];
    }
}
