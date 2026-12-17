<?php

declare(strict_types=1);

use App\Domain\Metrics\Enums\HealthStatus;
use App\Jobs\Metrics\RecomputeRepositoryMetricsJob;
use App\Models\Commit;
use App\Models\Contributor;
use App\Models\HealthScore;
use App\Models\Issue;
use App\Models\PullRequest;
use App\Models\Release;
use App\Models\Repository;
use App\Models\RepositoryMetric;

it('runs full metrics pipeline, excludes bots by default, and computes bus factor and elephant factor', function (): void {
    $repo = Repository::factory()->create([
        'github_created_at' => now()->subYears(2),
        'last_synced_at' => now(),
    ]);

    $humans = collect([
        Contributor::factory()->create(['company' => 'AcmeCorp', 'is_bot' => false]),
        Contributor::factory()->create(['company' => 'BetaOrg', 'is_bot' => false]),
        Contributor::factory()->create(['company' => 'GammaTech', 'is_bot' => false]),
    ]);
    $bot = Contributor::factory()->bot()->create();

    // 18 human non-merge commits across 9 weeks (6 per author -> bus factor = 2, elephant factor = 2)
    foreach ($humans as $hIdx => $human) {
        for ($i = 0; $i < 6; $i++) {
            Commit::query()->create([
                'repository_id' => $repo->id,
                'contributor_id' => $human->id,
                'sha' => hash('sha1', "h-{$hIdx}-{$i}"),
                'committed_at' => now()->subDays(($i * 10) + $hIdx + 1),
                'additions' => 30,
                'deletions' => 10,
                'is_merge' => false,
            ]);
        }
    }

    // 50 bot commits that MUST NOT distort bus factor when exclude_bots=true
    for ($b = 0; $b < 50; $b++) {
        Commit::query()->create([
            'repository_id' => $repo->id,
            'contributor_id' => $bot->id,
            'sha' => hash('sha1', "bot-{$b}"),
            'committed_at' => now()->subDays($b + 1),
            'is_merge' => false,
        ]);
    }

    // 5 human issues & 6 merged human PRs
    for ($i = 1; $i <= 5; $i++) {
        $opened = now()->subDays($i * 8);
        Issue::query()->create([
            'repository_id' => $repo->id,
            'github_id' => 10000 + $i,
            'number' => $i,
            'author_contributor_id' => $humans[0]->id,
            'state' => 'closed',
            'opened_at' => $opened,
            'closed_at' => $opened->copy()->addHours(24),
            'first_human_response_at' => $opened->copy()->addHours(8),
            'github_updated_at' => $opened->copy()->addHours(24),
        ]);
    }

    for ($p = 1; $p <= 6; $p++) {
        $opened = now()->subDays($p * 7);
        PullRequest::query()->create([
            'repository_id' => $repo->id,
            'github_id' => 20000 + $p,
            'number' => 100 + $p,
            'author_contributor_id' => $humans[1]->id,
            'state' => 'merged',
            'opened_at' => $opened,
            'closed_at' => $opened->copy()->addHours(20),
            'merged_at' => $opened->copy()->addHours(20),
            'first_human_response_at' => $opened->copy()->addHours(6),
            'first_review_at' => $opened->copy()->addHours(6),
            'github_updated_at' => $opened->copy()->addHours(20),
        ]);
    }

    // 3 SemVer releases
    foreach ([['v1.2.0', 10], ['v1.1.0', 40], ['v1.0.0', 70]] as [$tag, $daysAgo]) {
        Release::factory()->for($repo)->create([
            'tag_name' => $tag,
            'published_at' => now()->subDays($daysAgo),
        ]);
    }

    RecomputeRepositoryMetricsJob::dispatchSync($repo->id);

    $busFactorNoBots = RepositoryMetric::query()
        ->where('repository_id', $repo->id)
        ->where('metric_key', 'bus_factor')
        ->where('window_days', 90)
        ->where('exclude_bots', true)
        ->value('value');

    $busFactorWithBots = RepositoryMetric::query()
        ->where('repository_id', $repo->id)
        ->where('metric_key', 'bus_factor')
        ->where('window_days', 90)
        ->where('exclude_bots', false)
        ->value('value');

    $elephantFactor = RepositoryMetric::query()
        ->where('repository_id', $repo->id)
        ->where('metric_key', 'elephant_factor')
        ->where('window_days', 90)
        ->where('exclude_bots', true)
        ->value('value');

    $score = HealthScore::query()
        ->where('repository_id', $repo->id)
        ->where('is_current', true)
        ->where('exclude_bots', true)
        ->firstOrFail();

    expect((float) $busFactorNoBots)->toBe(2.0)
        ->and((float) $busFactorWithBots)->toBe(1.0) // bot dominates 50/68 commits when included
        ->and((float) $elephantFactor)->toBe(2.0)
        ->and($score->status)->toBe(HealthStatus::Scored)
        ->and($score->overall_score)->toBeGreaterThan(75.0)
        ->and($score->data_coverage_pct)->toBeGreaterThanOrEqual(60.0);
});
