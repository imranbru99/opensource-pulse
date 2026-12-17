<?php

declare(strict_types=1);

use App\Domain\Alerts\Actions\EvaluateAlertsForRepositoryAction;
use App\Domain\Alerts\Enums\AlertRuleType;
use App\Domain\Alerts\Services\SsrfSafeUrlValidator;
use App\Domain\Metrics\Enums\HealthStatus;
use App\Models\AlertEvent;
use App\Models\AlertRule;
use App\Models\HealthScore;
use App\Models\Release;
use App\Models\Repository;
use App\Models\User;
use App\Models\Watchlist;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

it('blocks SSRF targets on user webhook URLs', function (): void {
    $validator = new SsrfSafeUrlValidator;

    expect(fn () => $validator->assertSafe('http://example.com/hook', false))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $validator->assertSafe('https://127.0.0.1/hook', false))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $validator->assertSafe('https://169.254.169.254/latest/meta-data', false))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $validator->assertSafe('https://10.0.0.5/internal', false))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $validator->assertSafe('https://localhost/hook', false))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $validator->assertSafe('https://hooks.slack.com/services/T/B/X', false))->not->toThrow(InvalidArgumentException::class);
});

it('evaluates alert rules, deduplicates events, signs outbound webhooks, and supports one-click unsubscribe', function (): void {
    Http::fake(['https://hooks.example.org/*' => Http::response(['ok' => true], 200)]);

    $user = User::factory()->create();
    $repo = Repository::factory()->create();
    Release::factory()->for($repo)->create(['tag_name' => 'v3.0.0', 'published_at' => now()->subHour()]);

    // Previous and current score for score drop rule
    HealthScore::query()->create([
        'repository_id' => $repo->id,
        'formula_version' => 'v1.0',
        'window_days' => 90,
        'exclude_bots' => true,
        'status' => HealthStatus::Scored,
        'overall_score' => 88.0,
        'data_coverage_pct' => 100.0,
        'explanation' => [],
        'is_current' => false,
        'computed_at' => now()->subDay(),
    ]);
    HealthScore::query()->create([
        'repository_id' => $repo->id,
        'formula_version' => 'v1.0',
        'window_days' => 90,
        'exclude_bots' => true,
        'status' => HealthStatus::Scored,
        'overall_score' => 71.0,
        'data_coverage_pct' => 100.0,
        'explanation' => [],
        'is_current' => true,
        'computed_at' => now(),
    ]);

    $releaseRule = AlertRule::query()->create([
        'user_id' => $user->id,
        'repository_id' => $repo->id,
        'rule_type' => AlertRuleType::NewRelease,
        'threshold' => ['include_prereleases' => false],
        'channels' => ['in_app', 'webhook'],
        'webhook_url' => 'https://hooks.example.org/pulse',
        'webhook_secret' => 'wh_secret_abc',
        'is_active' => true,
    ]);

    AlertRule::query()->create([
        'user_id' => $user->id,
        'repository_id' => $repo->id,
        'rule_type' => AlertRuleType::ScoreDrop,
        'threshold' => ['points' => 10],
        'channels' => ['in_app'],
        'is_active' => true,
    ]);

    $evaluator = app(EvaluateAlertsForRepositoryAction::class);
    $events = $evaluator->execute($repo, resolveWebhookDns: false);

    expect($events)->toHaveCount(2)
        ->and(AlertEvent::query()->count())->toBe(2)
        ->and($user->notifications()->count())->toBe(2);

    Http::assertSent(fn (Request $req): bool => $req->url() === 'https://hooks.example.org/pulse'
        && $req->hasHeader('X-Pulse-Signature-256'));

    // Re-running must deduplicate (0 new events)
    expect($evaluator->execute($repo, resolveWebhookDns: false))->toHaveCount(0);

    // One-click unsubscribe deactivates rule
    $this->get(route('alerts.unsubscribe', ['token' => $releaseRule->unsubscribe_token]))
        ->assertOk()
        ->assertSee('Alert Unsubscribed');

    expect($releaseRule->fresh()?->is_active)->toBeFalse();
});

it('sends weekly watchlist digests and renders Filament /app resources cleanly', function (): void {
    Mail::fake();

    $user = User::factory()->create(['digest_frequency' => 'weekly']);
    $repo = Repository::factory()->create();
    $watchlist = Watchlist::query()->create(['user_id' => $user->id, 'name' => 'Stack']);
    $watchlist->repositories()->attach($repo->id);

    $this->artisan('pulse:send-weekly-digest')->assertSuccessful();

    $this->actingAs($user)->get('/app/watchlists')->assertOk();
    $this->actingAs($user)->get('/app/collections')->assertOk();
    $this->actingAs($user)->get('/app/alert-rules')->assertOk();
    $this->actingAs($user)->get('/app/api-tokens')->assertOk();
});
