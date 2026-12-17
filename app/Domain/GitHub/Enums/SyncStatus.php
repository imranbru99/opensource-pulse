<?php

declare(strict_types=1);

namespace App\Domain\GitHub\Enums;

enum SyncStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case PausedRateLimit = 'paused_rate_limit';
    case Completed = 'completed';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
}
