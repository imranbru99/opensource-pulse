<?php

declare(strict_types=1);

namespace App\Domain\Repositories\Actions;

use App\Domain\GitHub\Client\GitHubClient;
use App\Domain\GitHub\DTOs\GitHubToken;
use App\Domain\GitHub\Enums\TokenSource;
use App\Domain\GitHub\Exceptions\GitHubApiException;
use App\Models\Repository;
use App\Models\RepositoryTrafficSnapshot;
use Illuminate\Support\Carbon;

final class SyncTrafficSnapshotAction
{
    public function __construct(
        private readonly GitHubClient $client,
    ) {}

    public function execute(Repository $repository, GitHubToken $token): int
    {
        // Traffic data requires elevated repository access; only attempt with installation or maintainer OAuth token
        if ($token->source === TokenSource::ServerPool) {
            return 0;
        }

        $hasActiveClaim = $repository->claims()->whereNull('revoked_at')->exists();
        if (! $hasActiveClaim && $repository->github_installation_id === null) {
            return 0;
        }

        $saved = 0;
        try {
            $views = $this->client->restGet("repos/{$repository->owner}/{$repository->name}/traffic/views", $token, repositoryId: $repository->id);
            if (is_array($views->data['views'] ?? null)) {
                foreach ($views->data['views'] as $entry) {
                    if (! is_array($entry) || empty($entry['timestamp'])) {
                        continue;
                    }
                    $date = Carbon::parse((string) $entry['timestamp'])->startOfDay();
                    RepositoryTrafficSnapshot::query()->updateOrCreate(
                        ['repository_id' => $repository->id, 'snapshot_date' => $date],
                        [
                            'views_count' => (int) ($entry['count'] ?? 0),
                            'views_uniques' => (int) ($entry['uniques'] ?? 0),
                        ]
                    );
                    $saved++;
                }
            }

            $clones = $this->client->restGet("repos/{$repository->owner}/{$repository->name}/traffic/clones", $token, repositoryId: $repository->id);
            if (is_array($clones->data['clones'] ?? null)) {
                foreach ($clones->data['clones'] as $entry) {
                    if (! is_array($entry) || empty($entry['timestamp'])) {
                        continue;
                    }
                    $date = Carbon::parse((string) $entry['timestamp'])->startOfDay();
                    RepositoryTrafficSnapshot::query()->updateOrCreate(
                        ['repository_id' => $repository->id, 'snapshot_date' => $date],
                        [
                            'clones_count' => (int) ($entry['count'] ?? 0),
                            'clones_uniques' => (int) ($entry['uniques'] ?? 0),
                        ]
                    );
                    $saved++;
                }
            }
        } catch (GitHubApiException) {
            // 403 expected if token lacks administration:read/push access
            return $saved;
        }

        return $saved;
    }
}
