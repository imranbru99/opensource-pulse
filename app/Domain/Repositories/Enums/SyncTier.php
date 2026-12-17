<?php

declare(strict_types=1);

namespace App\Domain\Repositories\Enums;

enum SyncTier: string
{
    case Hot = 'hot';
    case Warm = 'warm';
    case Cold = 'cold';

    public function intervalHours(): int
    {
        return match ($this) {
            self::Hot => (int) config('pulse.sync.hot_interval_hours', 6),
            self::Warm => (int) config('pulse.sync.warm_interval_hours', 24),
            self::Cold => (int) config('pulse.sync.cold_interval_hours', 168),
        };
    }
}
