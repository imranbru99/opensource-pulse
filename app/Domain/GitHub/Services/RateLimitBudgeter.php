<?php

declare(strict_types=1);

namespace App\Domain\GitHub\Services;

use App\Domain\GitHub\DTOs\GitHubToken;
use App\Domain\GitHub\DTOs\RateLimitState;
use App\Models\ApiUsageLog;
use App\Models\ServerToken;
use Illuminate\Support\Facades\Cache;

final class RateLimitBudgeter
{
    public function isCoolingDown(GitHubToken $token, string $apiType): bool
    {
        return Cache::has($this->cooldownKey($token, $apiType));
    }

    public function cooldownSecondsRemaining(GitHubToken $token, string $apiType): int
    {
        $until = Cache::get($this->cooldownKey($token, $apiType));
        if (! is_int($until)) {
            return 0;
        }

        return max(0, $until - time());
    }

    public function markCooldown(GitHubToken $token, string $apiType, int $seconds): void
    {
        $jitter = random_int(3, 15);
        $total = max(5, $seconds) + $jitter;
        Cache::put($this->cooldownKey($token, $apiType), time() + $total, $total);
    }

    public function recordUsage(
        GitHubToken $token,
        string $apiType,
        string $endpoint,
        int $httpStatus,
        int $durationMs,
        ?RateLimitState $rateLimit,
        ?int $repositoryId = null,
    ): void {
        ApiUsageLog::query()->create([
            'token_source' => $token->source->value,
            'token_identifier' => $token->identifier,
            'api_type' => $apiType,
            'endpoint' => substr($endpoint, 0, 150),
            'http_status' => $httpStatus,
            'cost' => $rateLimit !== null ? $rateLimit->cost : 1,
            'remaining' => $rateLimit !== null ? $rateLimit->remaining : null,
            'duration_ms' => $durationMs,
            'repository_id' => $repositoryId,
        ]);

        if ($rateLimit !== null) {
            Cache::put($this->stateKey($token, $apiType), [
                'limit' => $rateLimit->limit,
                'remaining' => $rateLimit->remaining,
                'reset_at' => $rateLimit->resetAt?->timestamp,
            ], 3600);

            if ($token->serverTokenId !== null) {
                $updates = ['last_used_at' => now()];
                if ($apiType === 'graphql') {
                    $updates['graphql_limit'] = $rateLimit->limit;
                    $updates['graphql_remaining'] = $rateLimit->remaining;
                    $updates['graphql_reset_at'] = $rateLimit->resetAt;
                } else {
                    $updates['rest_limit'] = $rateLimit->limit;
                    $updates['rest_remaining'] = $rateLimit->remaining;
                    $updates['rest_reset_at'] = $rateLimit->resetAt;
                }
                ServerToken::query()->whereKey($token->serverTokenId)->update($updates);
            }

            if ($rateLimit->isLow()) {
                $this->markCooldown($token, $apiType, $rateLimit->secondsUntilReset());
            }
        }
    }

    public function computeBackoffSeconds(int $attempt, ?int $retryAfterHeader = null): int
    {
        if ($retryAfterHeader !== null && $retryAfterHeader > 0) {
            return min(3600, $retryAfterHeader + random_int(2, 12));
        }

        $base = min(3600, (int) (60 * (2 ** max(0, $attempt - 1))));

        return max(10, random_int((int) floor($base * 0.5), $base));
    }

    private function cooldownKey(GitHubToken $token, string $apiType): string
    {
        return "gh:cooldown:{$apiType}:{$token->tokenHash()}";
    }

    private function stateKey(GitHubToken $token, string $apiType): string
    {
        return "gh:ratelimit:{$apiType}:{$token->tokenHash()}";
    }
}
