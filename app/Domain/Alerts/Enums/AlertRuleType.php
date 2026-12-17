<?php

declare(strict_types=1);

namespace App\Domain\Alerts\Enums;

enum AlertRuleType: string
{
    case NewRelease = 'new_release';
    case ScoreDrop = 'score_drop';
    case NoCommitsDays = 'no_commits_days';
    case ResponseTimeAbove = 'response_time_above';
    case BusFactorDrop = 'bus_factor_drop';

    public function label(): string
    {
        return match ($this) {
            self::NewRelease => 'New release published',
            self::ScoreDrop => 'Health score drop',
            self::NoCommitsDays => 'No commits for N days',
            self::ResponseTimeAbove => 'Response time above N hours',
            self::BusFactorDrop => 'Bus factor drops below N',
        };
    }
}
