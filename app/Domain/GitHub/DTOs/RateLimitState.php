<?php

declare(strict_types=1);

namespace App\Domain\GitHub\DTOs;

use Illuminate\Support\Carbon;

final readonly class RateLimitState
{
    public function __construct(
        public int $limit,
        public int $remaining,
        public ?Carbon $resetAt,
        public int $cost = 1,
    ) {}

    public function isLow(): bool
    {
        $minRemaining = (int) config('pulse.github.rate_limit_min_remaining', 100);
        $floorPct = (int) config('pulse.github.rate_limit_safety_floor_pct', 5);
        $threshold = max($minRemaining, (int) ceil($this->limit * ($floorPct / 100)));

        return $this->remaining <= $threshold;
    }

    public function secondsUntilReset(): int
    {
        if ($this->resetAt === null) {
            return 60;
        }

        return max(5, (int) now()->diffInSeconds($this->resetAt, false));
    }
}
