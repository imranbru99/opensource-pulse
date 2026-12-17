<?php

declare(strict_types=1);

namespace App\Domain\AI\Contracts;

interface AiInsightsProviderInterface
{
    public function name(): string;

    public function model(): string;

    /**
     * Generates a concise Markdown summary strictly from precomputed numeric metrics.
     *
     * @param  array<string, mixed>  $structuredMetrics
     * @return array{markdown: string, tokens_used: int, estimated_cost_usd: float}|null
     */
    public function summarizeMetrics(string $repositoryFullName, array $structuredMetrics): ?array;
}
