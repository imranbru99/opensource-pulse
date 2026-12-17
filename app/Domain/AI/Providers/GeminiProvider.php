<?php

declare(strict_types=1);

namespace App\Domain\AI\Providers;

use App\Domain\AI\Contracts\AiInsightsProviderInterface;
use Illuminate\Support\Facades\Http;

final class GeminiProvider implements AiInsightsProviderInterface
{
    public function name(): string
    {
        return 'gemini';
    }

    public function model(): string
    {
        return (string) config('pulse.ai.gemini.model', 'gemini-2.5-flash');
    }

    public function summarizeMetrics(string $repositoryFullName, array $structuredMetrics): ?array
    {
        $apiKey = (string) config('pulse.ai.gemini.api_key', '');
        if ($apiKey === '') {
            return null;
        }

        $baseUrl = rtrim((string) config('pulse.ai.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $model = $this->model();
        $payloadJson = (string) json_encode($structuredMetrics, JSON_PRETTY_PRINT);

        $response = Http::timeout(30)
            ->post("{$baseUrl}/models/{$model}:generateContent?key={$apiKey}", [
                'contents' => [
                    [
                        'parts' => [[
                            'text' => "Summarize ONLY these precomputed numeric GitHub repository metrics in 3 concise objective bullets for {$repositoryFullName}. Never score or judge individuals.\n\n{$payloadJson}",
                        ]],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.2,
                    'maxOutputTokens' => 300,
                ],
            ]);

        if (! $response->successful()) {
            return null;
        }

        $text = trim((string) $response->json('candidates.0.content.parts.0.text', ''));
        if ($text === '') {
            return null;
        }

        $tokens = (int) $response->json('usageMetadata.totalTokenCount', 0);

        return [
            'markdown' => $text,
            'tokens_used' => $tokens,
            'estimated_cost_usd' => round(($tokens / 1_000_000) * 0.40, 6),
        ];
    }
}
