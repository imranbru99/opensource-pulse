<?php

declare(strict_types=1);

use App\Jobs\AI\GenerateRepositoryAiSummaryJob;
use App\Models\AiInsight;
use App\Models\Repository;
use App\Models\Setting;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Http;

it('works completely without any AI configuration or API key (off by default)', function (): void {
    $this->seed(DatabaseSeeder::class);
    Http::fake();

    $repo = Repository::query()->firstOrFail();
    GenerateRepositoryAiSummaryJob::dispatchSync($repo->id);

    expect(AiInsight::query()->count())->toBe(0);
    Http::assertNothingSent();

    $this->get("/r/{$repo->owner}/{$repo->name}")->assertOk();
});

it('generates cached, sanitized, cost-capped AI summaries from computed metrics when enabled', function (): void {
    $this->seed(DatabaseSeeder::class);

    Setting::setValue('ai', 'enabled', true);
    Setting::setValue('ai', 'provider', 'openai');
    Setting::setValue('ai', 'monthly_budget_usd', 1.0);
    config()->set('pulse.ai.openai.api_key', 'sk-fake-test');

    Http::fake([
        'https://api.openai.com/v1/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => "- Healthy release cadence\n- Fast maintainer review\n<script>alert(1)</script>"]]],
            'usage' => ['total_tokens' => 250],
        ], 200),
    ]);

    $repo = Repository::query()->where('full_name', 'pulse-org/beacon-framework')->firstOrFail();

    // First run calls OpenAI & stores sanitized summary
    GenerateRepositoryAiSummaryJob::dispatchSync($repo->id);
    expect(AiInsight::query()->count())->toBe(1);

    $insight = AiInsight::query()->firstOrFail();
    expect($insight->summary_html_sanitized)->toContain('Healthy release cadence')
        ->not->toContain('<script>');

    // Second run with identical metrics hits input_hash cache (no extra HTTP call!)
    GenerateRepositoryAiSummaryJob::dispatchSync($repo->id);
    Http::assertSentCount(1);

    // Exceeding monthly budget cap blocks any further generation
    $insight->update(['estimated_cost_usd' => 2.50]);
    $repo2 = Repository::query()->where('full_name', 'pulse-org/tiny-crypto-stable')->firstOrFail();
    GenerateRepositoryAiSummaryJob::dispatchSync($repo2->id);
    Http::assertSentCount(1);
});
