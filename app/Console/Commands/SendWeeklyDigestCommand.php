<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

final class SendWeeklyDigestCommand extends Command
{
    protected $signature = 'pulse:send-weekly-digest';

    protected $description = 'Send weekly watchlist health summary digest emails to opted-in users.';

    public function handle(): int
    {
        $count = 0;

        User::query()
            ->where('digest_frequency', 'weekly')
            ->whereNotNull('email')
            ->with(['watchlists.repositories.currentHealthScore'])
            ->chunk(100, function ($users) use (&$count): void {
                foreach ($users as $user) {
                    $repos = $user->watchlists->flatMap->repositories->unique('id');
                    if ($repos->isEmpty() || $user->email === null) {
                        continue;
                    }

                    $lines = $repos->map(fn ($r): string => sprintf(
                        '- %s: %s (%s)',
                        $r->full_name,
                        $r->currentHealthScore?->overall_score !== null ? number_format($r->currentHealthScore->overall_score, 1).'/100' : 'Not scored',
                        $r->currentHealthScore?->bandLabel() ?? 'Pending'
                    ))->implode("\n");

                    Mail::raw(
                        "Weekly OpenSource Pulse Watchlist Digest\n\n{$lines}\n\nManage preferences in ".url('/app'),
                        function ($msg) use ($user): void {
                            $msg->to((string) $user->email)->subject('Your Weekly OpenSource Pulse Digest');
                        }
                    );
                    $count++;
                }
            });

        $this->info("Sent {$count} weekly digest email(s).");

        return self::SUCCESS;
    }
}
