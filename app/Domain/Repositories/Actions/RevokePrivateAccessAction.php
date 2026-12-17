<?php

declare(strict_types=1);

namespace App\Domain\Repositories\Actions;

use App\Models\AuditLog;
use App\Models\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Purges all private repository analytics data immediately when access is revoked.
 */
final class RevokePrivateAccessAction
{
    public function execute(Repository $repository, string $reason = 'access_revoked'): void
    {
        DB::transaction(function () use ($repository, $reason): void {
            $repository->commits()->delete();
            $repository->releases()->delete();
            $repository->issues()->delete();
            $repository->pullRequests()->delete();
            $repository->metrics()->delete();
            $repository->healthScores()->delete();
            $repository->snapshots()->delete();
            $repository->trafficSnapshots()->delete();
            $repository->contributorWeeklyStats()->delete();
            $repository->syncCursors()->delete();
            $repository->aiInsights()->delete();
            $repository->claims()->update(['revoked_at' => now()]);

            $repository->forceFill([
                'github_installation_id' => null,
                'last_synced_at' => null,
                'next_sync_at' => null,
            ])->save();

            AuditLog::record('repository.private_access_revoked', $repository, new: ['reason' => $reason]);
        });

        Cache::forget("repo:report:{$repository->id}");
    }
}
