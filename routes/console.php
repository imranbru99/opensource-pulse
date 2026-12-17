<?php

declare(strict_types=1);

use App\Console\Commands\ScheduleTieredSyncsCommand;
use App\Console\Commands\SendWeeklyDigestCommand;
use Illuminate\Support\Facades\Schedule;

Schedule::command(ScheduleTieredSyncsCommand::class)->everyFifteenMinutes()->withoutOverlapping();
Schedule::command(SendWeeklyDigestCommand::class)->weeklyOn(1, '08:00')->withoutOverlapping();
