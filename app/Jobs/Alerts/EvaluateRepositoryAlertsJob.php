<?php

declare(strict_types=1);

namespace App\Jobs\Alerts;

use App\Domain\Alerts\Actions\EvaluateAlertsForRepositoryAction;
use App\Models\Repository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class EvaluateRepositoryAlertsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $repositoryId,
    ) {}

    public function handle(EvaluateAlertsForRepositoryAction $evaluator): void
    {
        $repo = Repository::withPrivateAndOptedOut()->find($this->repositoryId);
        if ($repo === null || $repo->is_opted_out) {
            return;
        }

        $evaluator->execute($repo);
    }
}
