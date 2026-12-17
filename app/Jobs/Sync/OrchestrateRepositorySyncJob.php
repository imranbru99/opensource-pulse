<?php

declare(strict_types=1);

namespace App\Jobs\Sync;

use App\Domain\GitHub\Enums\SyncStatus;
use App\Domain\GitHub\Exceptions\RateLimitExceededException;
use App\Domain\GitHub\Exceptions\RepoNotFoundException;
use App\Domain\GitHub\Services\TokenPoolManager;
use App\Domain\Issues\Actions\SyncIssuesAndPrsAction;
use App\Domain\Releases\Actions\SyncReleasesAction;
use App\Domain\Repositories\Actions\RevokePrivateAccessAction;
use App\Domain\Repositories\Actions\SyncCommitsChunkAction;
use App\Domain\Repositories\Actions\SyncRepositoryMetadataAction;
use App\Domain\Repositories\Actions\SyncTrafficSnapshotAction;
use App\Domain\Repositories\Actions\TakeDailySnapshotAction;
use App\Jobs\Metrics\RecomputeRepositoryMetricsJob;
use App\Models\Repository;
use App\Models\SyncRun;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Throwable;

final class OrchestrateRepositorySyncJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 6;

    public int $timeout = 600;

    public int $uniqueFor = 300;

    public function __construct(
        public readonly int $repositoryId,
        public readonly int $syncRunId,
        public readonly ?int $requestingUserId = null,
    ) {}

    public function uniqueId(): string
    {
        return "repo-sync:{$this->repositoryId}";
    }

    public function handle(
        TokenPoolManager $tokenPool,
        SyncRepositoryMetadataAction $syncMetadata,
        SyncCommitsChunkAction $syncCommits,
        SyncReleasesAction $syncReleases,
        SyncIssuesAndPrsAction $syncIssuesAndPrs,
        SyncTrafficSnapshotAction $syncTraffic,
        TakeDailySnapshotAction $takeSnapshot,
        RevokePrivateAccessAction $revokePrivate,
    ): void {
        $repository = Repository::withPrivateAndOptedOut()->find($this->repositoryId);
        $syncRun = SyncRun::query()->find($this->syncRunId);

        if ($repository === null || $syncRun === null || $repository->is_opted_out) {
            return;
        }

        $lock = Cache::lock("lock:repo-sync:{$repository->id}", 300);
        if (! $lock->get()) {
            $this->release(30);

            return;
        }

        $stats = is_array($syncRun->stats) ? $syncRun->stats : [];

        try {
            $syncRun->forceFill([
                'status' => SyncStatus::Running,
                'started_at' => $syncRun->started_at ?? now(),
                'error_message' => null,
            ])->save();

            // Stage 1: Metadata & Hygiene
            $syncRun->forceFill(['current_stage' => 'metadata', 'progress_pct' => 15])->save();
            $gqlToken = $tokenPool->resolveForRepository($repository, $this->requestingUserId, 'graphql');
            $repository = $syncMetadata->execute($repository, $gqlToken);

            // Stage 2: Commits (cursor-resumable)
            $syncRun->forceFill(['current_stage' => 'commits', 'progress_pct' => 40])->save();
            $commitsResult = $syncCommits->execute($repository, $gqlToken);
            $stats['commits_synced'] = ($stats['commits_synced'] ?? 0) + $commitsResult['synced'];

            if (! $commitsResult['completed']) {
                $syncRun->forceFill(['stats' => $stats, 'progress_pct' => 50])->save();
                $this->release(5);

                return;
            }

            // Stage 3: Releases / Tag fallback
            $syncRun->forceFill(['current_stage' => 'releases', 'progress_pct' => 65])->save();
            $stats['releases_synced'] = $syncReleases->execute($repository, $gqlToken);

            // Stage 4: Issues, PRs, Reviews, Comments Metadata
            $syncRun->forceFill(['current_stage' => 'issues_prs', 'progress_pct' => 80])->save();
            $issuePrStats = $syncIssuesAndPrs->execute($repository, $gqlToken);
            $stats['issues_synced'] = $issuePrStats['issues'];
            $stats['prs_synced'] = $issuePrStats['prs'];

            // Stage 5: Traffic snapshots (verified maintainers only)
            $syncRun->forceFill(['current_stage' => 'traffic', 'progress_pct' => 90])->save();
            $restToken = $tokenPool->resolveForRepository($repository, $this->requestingUserId, 'rest');
            $stats['traffic_snapshots'] = $syncTraffic->execute($repository, $restToken);

            // Stage 6: Mark synced, daily snapshot & dispatch metrics recomputation
            $repository->forceFill([
                'last_synced_at' => now(),
                'next_sync_at' => now()->addHours($repository->sync_tier->intervalHours()),
            ])->save();

            $takeSnapshot->execute($repository);

            $syncRun->forceFill([
                'status' => SyncStatus::Completed,
                'current_stage' => 'completed',
                'progress_pct' => 100,
                'stats' => $stats,
                'finished_at' => now(),
            ])->save();

            if (class_exists(RecomputeRepositoryMetricsJob::class)) {
                RecomputeRepositoryMetricsJob::dispatch($repository->id)->onQueue('metrics');
            }
        } catch (RateLimitExceededException $e) {
            $syncRun->forceFill([
                'status' => SyncStatus::PausedRateLimit,
                'stats' => $stats,
                'error_message' => $e->getMessage(),
            ])->save();

            $this->release(max(10, $e->retryAfterSeconds));
        } catch (RepoNotFoundException $e) {
            if ($repository->isPrivate()) {
                $revokePrivate->execute($repository, 'github_404_private_revoked');
            }

            $syncRun->forceFill([
                'status' => SyncStatus::Failed,
                'error_message' => $e->getMessage(),
                'finished_at' => now(),
            ])->save();
        } catch (Throwable $e) {
            $syncRun->forceFill([
                'status' => SyncStatus::Failed,
                'stats' => $stats,
                'error_message' => substr($e->getMessage(), 0, 1000),
                'finished_at' => now(),
            ])->save();

            throw $e;
        } finally {
            $lock->release();
        }
    }
}
