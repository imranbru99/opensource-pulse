<?php

declare(strict_types=1);

namespace App\Domain\Repositories\Actions;

use App\Models\Repository;
use App\Models\RepositorySnapshot;

final class TakeDailySnapshotAction
{
    public function execute(Repository $repository): RepositorySnapshot
    {
        $score = $repository->currentHealthScore()->value('overall_score');

        return RepositorySnapshot::query()->updateOrCreate(
            [
                'repository_id' => $repository->id,
                'snapshot_date' => now()->startOfDay(),
            ],
            [
                'stars_count' => $repository->stars_count,
                'forks_count' => $repository->forks_count,
                'watchers_count' => $repository->watchers_count,
                'open_issues_count' => $repository->open_issues_count,
                'open_prs_count' => $repository->open_prs_count,
                'health_score' => $score !== null ? (float) $score : null,
            ]
        );
    }
}
