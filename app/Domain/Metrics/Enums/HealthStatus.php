<?php

declare(strict_types=1);

namespace App\Domain\Metrics\Enums;

enum HealthStatus: string
{
    case Scored = 'scored';
    case InsufficientData = 'insufficient_data';
    case Archived = 'archived';
}
