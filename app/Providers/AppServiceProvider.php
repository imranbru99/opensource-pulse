<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\ApiUsageLog;
use App\Models\AuditLog;
use App\Models\Page;
use App\Models\Post;
use App\Models\RemovalRequest;
use App\Models\ScoringFormula;
use App\Models\ServerToken;
use App\Models\Setting;
use App\Models\SyncRun;
use App\Policies\AdminOnlyPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        foreach ([
            ApiUsageLog::class,
            AuditLog::class,
            Page::class,
            Post::class,
            RemovalRequest::class,
            ScoringFormula::class,
            ServerToken::class,
            Setting::class,
            SyncRun::class,
        ] as $adminModel) {
            Gate::policy($adminModel, AdminOnlyPolicy::class);
        }
    }
}
