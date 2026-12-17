<?php

declare(strict_types=1);

namespace App\Domain\AI\Services;

use App\Domain\AI\Contracts\AiInsightsProviderInterface;
use App\Domain\AI\Providers\GeminiProvider;
use App\Domain\AI\Providers\NullProvider;
use App\Domain\AI\Providers\OpenAiProvider;
use App\Models\AiInsight;
use App\Models\Setting;

final class AiInsightsManager
{
    public function isEnabled(): bool
    {
        return (bool) Setting::getValue('ai', 'enabled', config('pulse.ai.enabled', false));
    }

    public function withinMonthlyBudget(): bool
    {
        $cap = (float) Setting::getValue('ai', 'monthly_budget_usd', config('pulse.ai.monthly_budget_usd', 10.0));
        if ($cap <= 0.0) {
            return false;
        }

        $spentThisMonth = (float) AiInsight::query()
            ->where('generated_at', '>=', now()->startOfMonth())
            ->sum('estimated_cost_usd');

        return $spentThisMonth < $cap;
    }

    public function resolveProvider(): AiInsightsProviderInterface
    {
        if (! $this->isEnabled()) {
            return new NullProvider;
        }

        $provider = (string) Setting::getValue('ai', 'provider', config('pulse.ai.provider', 'null'));

        return match ($provider) {
            'openai' => new OpenAiProvider,
            'gemini' => new GeminiProvider,
            default => new NullProvider,
        };
    }
}
