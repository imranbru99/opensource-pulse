<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\GitHub\Enums\SyncStatus;
use App\Domain\Repositories\Enums\SyncTier;
use App\Jobs\Sync\OrchestrateRepositorySyncJob;
use App\Models\Repository;
use App\Models\SyncRun;
use Illuminate\Console\Command;

final class ScheduleTieredSyncsCommand extends Command
{
    protected $signature = 'pulse:sync-scheduled {--limit=50 : Maximum repositories to dispatch per run}';

    protected $description = 'Dispatch due Hot/Warm/Cold repository syncs and re-evaluate sync tiers.';

    public function handle(): int
    {
        $warmDays = (int) config('pulse.sync.warm_view_window_days', 30);

        // Demote Warm repos not viewed in 30 days to Cold (unless claimed or watched)
        Repository::query()
            ->where('sync_tier', SyncTier::Warm)
            ->where(function ($q) use ($warmDays): void {
                $q->whereNull('last_viewed_at')->orWhere('last_viewed_at', '<', now()->subDays($warmDays));
            })
            ->whereDoesntHave('claims', fn ($q) => $q->whereNull('revoked_at'))
            ->update(['sync_tier' => SyncTier::Cold]);

        $limit = (int) $this->option('limit');
        $due = Repository::withPrivateAndOptedOut()
            ->where('is_opted_out', false)
            ->where(function ($q): void {
                $q->whereNull('next_sync_at')->orWhere('next_sync_at', '<=', now());
            })
            ->orderByRaw("CASE sync_tier WHEN 'hot' THEN 1 WHEN 'warm' THEN 2 ELSE 3 END")
            ->orderBy('next_sync_at')
            ->limit($limit)
            ->get();

        $dispatched = 0;
        foreach ($due as $repo) {
            $run = SyncRun::query()->create([
                'repository_id' => $repo->id,
                'trigger_type' => 'scheduled',
                'status' => SyncStatus::Queued,
                'current_stage' => 'queued',
                'progress_pct' => 0,
            ]);

            OrchestrateRepositorySyncJob::dispatch($repo->id, $run->id)->onQueue('sync');
            $dispatched++;
        }

        $this->info("Dispatched {$dispatched} scheduled repository sync(s).");

        return self::SUCCESS;
    }
}
