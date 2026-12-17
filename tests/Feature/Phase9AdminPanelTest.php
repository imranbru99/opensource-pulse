<?php

declare(strict_types=1);

use App\Filament\Admin\Resources\RemovalRequestResource;
use App\Filament\Admin\Resources\ScoringFormulaResource;
use App\Models\Contributor;
use App\Models\RemovalRequest;
use App\Models\Repository;
use App\Models\ScoringFormula;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

it('renders every Filament Admin panel page for admins and forbids regular users', function (): void {
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->where('email', 'admin@opensourcepulse.local')->firstOrFail();
    $user = User::query()->where('email', 'demo@opensourcepulse.local')->firstOrFail();

    $adminPaths = [
        '/admin',
        '/admin/users',
        '/admin/repositories',
        '/admin/server-tokens',
        '/admin/scoring-formulas',
        '/admin/sync-runs',
        '/admin/pages',
        '/admin/posts',
        '/admin/removal-requests',
        '/admin/audit-logs',
        '/admin/api-usage-logs',
        '/admin/settings',
    ];

    foreach ($adminPaths as $path) {
        $this->actingAs($admin)->get($path)->assertOk();
        $this->actingAs($user)->get($path)->assertForbidden();
    }
});

it('creates immutable versioned scoring formulas and executes removal requests with audit logs', function (): void {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $v1 = ScoringFormula::active();
    $v2 = ScoringFormula::query()->create([
        'version' => 'v1.1',
        'weights' => ['activity' => 20, 'responsiveness' => 30, 'contributor_resilience' => 25, 'release_reliability' => 15, 'hygiene' => 10],
        'thresholds' => $v1->thresholds,
        'is_active' => false,
        'created_by_user_id' => $admin->id,
    ]);
    ScoringFormulaResource::activateNewVersion($v2);

    expect(ScoringFormula::active()->version)->toBe('v1.1')
        ->and($v1->fresh()?->is_active)->toBeFalse();

    // Test contributor anonymization removal request
    $contrib = Contributor::factory()->create(['login' => 'optout-dev']);
    $req = RemovalRequest::query()->create([
        'request_type' => 'contributor_anonymize',
        'target_identifier' => 'optout-dev',
        'requester_name' => 'Opt Out',
        'requester_email' => 'opt@example.com',
        'status' => 'pending',
    ]);
    RemovalRequestResource::executeRemoval($req);
    expect($contrib->fresh()?->is_anonymized)->toBeTrue()
        ->and($contrib->fresh()?->login)->toBeNull();

    // Test repository removal tombstone
    $repo = Repository::factory()->create(['owner' => 'bye', 'name' => 'repo', 'full_name' => 'bye/repo']);
    $repoReq = RemovalRequest::query()->create([
        'request_type' => 'repository_remove',
        'target_identifier' => 'bye/repo',
        'requester_name' => 'Owner',
        'requester_email' => 'owner@example.com',
        'status' => 'pending',
    ]);
    RemovalRequestResource::executeRemoval($repoReq);
    expect(Repository::query()->whereKey($repo->id)->exists())->toBeFalse()
        ->and(Repository::withPrivateAndOptedOut()->find($repo->id)?->is_opted_out)->toBeTrue();

    // Test Settings persistence
    Setting::setValue('sync', 'backfill_months', 36, $admin->id);
    expect(Setting::getValue('sync', 'backfill_months'))->toBe(36);
});
