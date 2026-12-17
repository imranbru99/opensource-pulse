<?php

declare(strict_types=1);

namespace App\Domain\AI\Providers;

use App\Domain\AI\Contracts\AiInsightsProviderInterface;

final class NullProvider implements AiInsightsProviderInterface
{
    public function name(): string
    {
        return 'null';
    }

    public function model(): string
    {
        return 'none';
    }

    public function summarizeMetrics(string $repositoryFullName, array $structuredMetrics): ?array
    {
        return null;
    }
}
