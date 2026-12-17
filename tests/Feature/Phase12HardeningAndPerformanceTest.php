<?php

declare(strict_types=1);

use App\Domain\Metrics\Enums\HealthStatus;
use App\Models\Contributor;
use App\Models\ContributorWeeklyStat;
use App\Models\HealthScore;
use App\Models\Repository;
use App\Models\RepositoryMetric;
use App\Models\ServerToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Finder\Finder;

it('enforces architectural rule that GitHub API HTTP calls live exclusively inside App\\Domain\\GitHub', function (): void {
    $finder = (new Finder)->files()->in(app_path())->name('*.php');

    foreach ($finder as $file) {
        $relative = str_replace('\\', '/', $file->getRelativePathname());
        $contents = $file->getContents();

        if (str_contains($contents, 'api.github.com')) {
            expect($relative)->toStartWith('Domain/GitHub/');
        }
    }
});

it('never stores commit email columns and hides all secrets from serialization', function (): void {
    expect(Schema::hasColumn('commits', 'email'))->toBeFalse()
        ->and(Schema::hasColumn('commits', 'author_email'))->toBeFalse()
        ->and(Schema::hasColumn('contributors', 'email'))->toBeFalse();

    $token = ServerToken::query()->create([
        'label' => 'Secret Pool',
        'token' => 'ghp_super_secret_pool_999',
        'is_active' => true,
    ]);

    expect($token->toArray())->not->toHaveKey('token');
});

it('serves a precomputed public report for a 100,000-commit scale repository under 500ms with zero raw commits queries', function (): void {
    $repo = Repository::factory()->create([
        'owner' => 'mega-org',
        'name' => 'linux-scale',
        'full_name' => 'mega-org/linux-scale',
        'stars_count' => 150000,
        'last_synced_at' => now(),
    ]);

    $contribs = Contributor::factory()->count(5)->create();
    // Simulate precomputed rollups representing 100,000 commits across 52 weeks (zero raw commits scanned on web request)
    $rows = [];
    for ($w = 0; $w < 52; $w++) {
        foreach ($contribs as $c) {
            $rows[] = [
                'repository_id' => $repo->id,
                'contributor_id' => $c->id,
                'week_start_date' => now()->subWeeks($w)->startOfWeek()->startOfDay()->toDateTimeString(),
                'commits_count' => 385,
                'non_merge_commits_count' => 350,
                'additions' => 5000,
                'deletions' => 2000,
                'prs_merged_count' => 12,
                'reviews_count' => 20,
                'is_bot' => false,
                'created_at' => now()->toDateTimeString(),
                'updated_at' => now()->toDateTimeString(),
            ];
        }
    }
    ContributorWeeklyStat::query()->insert($rows);

    RepositoryMetric::query()->create([
        'repository_id' => $repo->id,
        'metric_key' => 'commits_count',
        'window_days' => 90,
        'exclude_bots' => true,
        'value' => 100000,
        'sample_size' => 100000,
        'computed_at' => now(),
    ]);

    HealthScore::query()->create([
        'repository_id' => $repo->id,
        'formula_version' => 'v1.0',
        'window_days' => 90,
        'exclude_bots' => true,
        'status' => HealthStatus::Scored,
        'overall_score' => 94.5,
        'data_coverage_pct' => 100.0,
        'activity_score' => 98.0,
        'responsiveness_score' => 92.0,
        'contributor_resilience_score' => 96.0,
        'release_reliability_score' => 90.0,
        'hygiene_score' => 95.0,
        'explanation' => ['strongest_factors' => [], 'weakest_factors' => []],
        'is_current' => true,
        'computed_at' => now(),
    ]);

    // Warm cache
    $this->get('/r/mega-org/linux-scale')->assertOk();

    // Measure cached response time and assert ZERO queries hit raw `commits` table
    DB::enableQueryLog();
    $start = hrtime(true);
    $this->get('/r/mega-org/linux-scale')->assertOk()->assertSee('mega-org/linux-scale');
    $elapsedMs = (hrtime(true) - $start) / 1_000_000;
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $touchesCommits = collect($queries)->contains(fn (array $q): bool => str_contains(strtolower((string) $q['query']), 'from "commits"')
        || str_contains(strtolower((string) $q['query']), 'from `commits`'));

    expect($touchesCommits)->toBeFalse()
        ->and($elapsedMs)->toBeLessThan(500.0);
});
