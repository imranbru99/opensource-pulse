<?php

declare(strict_types=1);

namespace App\Jobs\Metrics;

use App\Domain\Contributors\Actions\ComputeContributorWeeklyStatsAction;
use App\Domain\Metrics\Calculators\RepositoryMetricsCalculator;
use App\Domain\Repositories\Actions\TakeDailySnapshotAction;
use App\Jobs\Alerts\EvaluateRepositoryAlertsJob;
use App\Models\Repository;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

final class RecomputeRepositoryMetricsJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 300;

    public function __construct(
        public readonly int $repositoryId,
    ) {}

    public function uniqueId(): string
    {
        return "repo-metrics:{$this->repositoryId}";
    }

    public function handle(
        ComputeContributorWeeklyStatsAction $weeklyStats,
        RepositoryMetricsCalculator $calculator,
        TakeDailySnapshotAction $snapshot,
    ): void {
        $repository = Repository::withPrivateAndOptedOut()->find($this->repositoryId);
        if ($repository === null || $repository->is_opted_out) {
            return;
        }

        $weeklyStats->execute($repository);
        $calculator->computeAll($repository);
        $snapshot->execute($repository);

        // Invalidate cached public reports & badges after recomputation
        Cache::forget("repo:report:{$repository->id}");
        Cache::forget("repo:badge:score:{$repository->id}");
        Cache::forget("repo:badge:release:{$repository->id}");

        EvaluateRepositoryAlertsJob::dispatch($repository->id)->onQueue('notifications');
    }
}
