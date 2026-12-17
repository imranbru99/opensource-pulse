<?php

declare(strict_types=1);

namespace App\Filament\Admin\Widgets;

use App\Domain\GitHub\Enums\SyncStatus;
use App\Models\RemovalRequest;
use App\Models\Repository;
use App\Models\ServerToken;
use App\Models\SyncRun;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class PulseStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $totalRepos = Repository::withPrivateAndOptedOut()->count();
        $activeSyncs = SyncRun::query()->whereIn('status', [SyncStatus::Queued, SyncStatus::Running])->count();
        $failedJobs = DB::table('failed_jobs')->count();
        $poolRemaining = (int) ServerToken::query()->where('is_active', true)->sum('rest_remaining');
        $pendingRemovals = RemovalRequest::query()->where('status', 'pending')->count();

        return [
            Stat::make('Tracked Repositories', number_format($totalRepos)),
            Stat::make('Users', number_format(User::query()->count())),
            Stat::make('Active Sync Runs', number_format($activeSyncs)),
            Stat::make('Token Pool REST Budget', number_format($poolRemaining)),
            Stat::make('Failed Queue Jobs', number_format($failedJobs))
                ->color($failedJobs > 0 ? 'danger' : 'success'),
            Stat::make('Pending Removal Requests', number_format($pendingRemovals))
                ->color($pendingRemovals > 0 ? 'warning' : 'success'),
        ];
    }
}
