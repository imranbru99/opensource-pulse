<?php

declare(strict_types=1);

namespace App\Jobs\AI;

use App\Domain\AI\Services\AiInsightsManager;
use App\Domain\Releases\Services\MarkdownSanitizer;
use App\Models\AiInsight;
use App\Models\Repository;
use App\Models\RepositoryMetric;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class GenerateRepositoryAiSummaryJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(
        public readonly int $repositoryId,
        public readonly int $windowDays = 90,
    ) {}

    public function handle(AiInsightsManager $manager, MarkdownSanitizer $sanitizer): void
    {
        if (! $manager->isEnabled() || ! $manager->withinMonthlyBudget()) {
            return;
        }

        $repository = Repository::withPrivateAndOptedOut()->with('currentHealthScore')->find($this->repositoryId);
        if ($repository === null || $repository->is_opted_out) {
            return;
        }

        $provider = $manager->resolveProvider();
        if ($provider->name() === 'null') {
            return;
        }

        // Strict privacy & prompt-injection guard: send computed numeric metrics ONLY
        $metrics = RepositoryMetric::query()
            ->where('repository_id', $repository->id)
            ->where('window_days', $this->windowDays)
            ->where('exclude_bots', true)
            ->pluck('value', 'metric_key')
            ->all();

        $score = $repository->currentHealthScore;
        $structured = [
            'window_days' => $this->windowDays,
            'overall_score' => $score?->overall_score,
            'status' => $score?->status->value,
            'maintenance_mode' => $score !== null && $score->maintenance_mode,
            'data_coverage_pct' => $score?->data_coverage_pct,
            'metrics' => $metrics,
        ];

        $inputHash = hash('sha256', $provider->name().':'.$provider->model().':'.json_encode($structured));

        // Cache hit -> skip remote API call completely
        if (AiInsight::query()
            ->where('repository_id', $repository->id)
            ->where('window_days', $this->windowDays)
            ->where('input_hash', $inputHash)
            ->exists()) {
            return;
        }

        $result = $provider->summarizeMetrics($repository->full_name, $structured);
        if ($result === null) {
            return;
        }

        AiInsight::query()->create([
            'repository_id' => $repository->id,
            'window_days' => $this->windowDays,
            'provider' => $provider->name(),
            'model' => $provider->model(),
            'input_hash' => $inputHash,
            'summary_markdown' => $result['markdown'],
            'summary_html_sanitized' => $sanitizer->toSafeHtml($result['markdown']),
            'tokens_used' => $result['tokens_used'],
            'estimated_cost_usd' => $result['estimated_cost_usd'],
            'generated_at' => now(),
        ]);
    }
}
