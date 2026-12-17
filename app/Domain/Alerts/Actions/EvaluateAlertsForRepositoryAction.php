<?php

declare(strict_types=1);

namespace App\Domain\Alerts\Actions;

use App\Domain\Alerts\Enums\AlertRuleType;
use App\Domain\Alerts\Services\SsrfSafeUrlValidator;
use App\Models\AlertEvent;
use App\Models\AlertRule;
use App\Models\HealthScore;
use App\Models\Repository;
use App\Models\RepositoryMetric;
use App\Notifications\RepositoryAlertNotification;
use Illuminate\Support\Facades\Http;
use Throwable;

final class EvaluateAlertsForRepositoryAction
{
    public function __construct(
        private readonly SsrfSafeUrlValidator $ssrfValidator,
    ) {}

    /** @return list<AlertEvent> */
    public function execute(Repository $repository, bool $resolveWebhookDns = true): array
    {
        $rules = AlertRule::query()
            ->where('is_active', true)
            ->where(function ($q) use ($repository): void {
                $q->where('repository_id', $repository->id)
                    ->orWhereHas('collection.repositories', fn ($sub) => $sub->where('repositories.id', $repository->id));
            })
            ->with('user')
            ->get();

        $triggered = [];

        foreach ($rules as $rule) {
            if ($rule->last_triggered_at !== null && $rule->last_triggered_at->gt(now()->subHours($rule->cooldown_hours))) {
                continue;
            }

            $match = $this->evaluateRule($rule, $repository);
            if ($match === null) {
                continue;
            }

            $dedupKey = hash('sha256', "{$rule->id}:{$repository->id}:{$match['event_id']}");
            if (AlertEvent::query()->where('dedup_key', $dedupKey)->exists()) {
                continue;
            }

            $payload = [
                'rule_id' => $rule->id,
                'rule_type' => $rule->rule_type->value,
                'repository' => $repository->full_name,
                'summary' => $match['summary'],
                'details' => $match['details'],
                'report_url' => route('repositories.show', [$repository->owner, $repository->name]),
                'triggered_at' => now()->toIso8601String(),
            ];

            $event = AlertEvent::query()->create([
                'alert_rule_id' => $rule->id,
                'repository_id' => $repository->id,
                'dedup_key' => $dedupKey,
                'payload' => $payload,
                'status' => 'pending',
                'triggered_at' => now(),
            ]);

            $dispatched = $this->dispatchChannels($rule, $event, $resolveWebhookDns);

            $event->forceFill([
                'dispatched_channels' => $dispatched,
                'status' => 'sent',
                'sent_at' => now(),
            ])->save();

            $rule->forceFill(['last_triggered_at' => now()])->save();
            $triggered[] = $event;
        }

        return $triggered;
    }

    /** @return array{event_id: string, summary: string, details: array<string, mixed>}|null */
    private function evaluateRule(AlertRule $rule, Repository $repository): ?array
    {
        $threshold = $rule->threshold;

        return match ($rule->rule_type) {
            AlertRuleType::NewRelease => $this->checkNewRelease($repository, $threshold),
            AlertRuleType::ScoreDrop => $this->checkScoreDrop($repository, $threshold),
            AlertRuleType::NoCommitsDays => $this->checkNoCommits($repository, $threshold),
            AlertRuleType::ResponseTimeAbove => $this->checkResponseTime($repository, $threshold),
            AlertRuleType::BusFactorDrop => $this->checkBusFactor($repository, $threshold),
        };
    }

    /**
     * @param  array<string, mixed>  $threshold
     * @return array{event_id: string, summary: string, details: array<string, mixed>}|null
     */
    private function checkNewRelease(Repository $repository, array $threshold): ?array
    {
        $includePre = (bool) ($threshold['include_prereleases'] ?? false);
        $latest = $repository->releases()
            ->where('is_draft', false)
            ->when(! $includePre, fn ($q) => $q->where('is_prerelease', false))
            ->whereNotNull('published_at')
            ->where('published_at', '>=', now()->subDays(7))
            ->orderByDesc('published_at')
            ->first();

        if ($latest === null) {
            return null;
        }

        return [
            'event_id' => "release:{$latest->tag_name}",
            'summary' => "New release {$latest->tag_name} published",
            'details' => ['tag' => $latest->tag_name, 'published_at' => $latest->published_at?->toIso8601String()],
        ];
    }

    /**
     * @param  array<string, mixed>  $threshold
     * @return array{event_id: string, summary: string, details: array<string, mixed>}|null
     */
    private function checkScoreDrop(Repository $repository, array $threshold): ?array
    {
        $minDrop = (float) ($threshold['points'] ?? 10.0);
        $scores = HealthScore::query()
            ->where('repository_id', $repository->id)
            ->where('window_days', 90)
            ->where('exclude_bots', true)
            ->whereNotNull('overall_score')
            ->orderByDesc('computed_at')
            ->limit(2)
            ->get();

        if ($scores->count() < 2) {
            return null;
        }

        $current = (float) $scores[0]->overall_score;
        $previous = (float) $scores[1]->overall_score;
        $drop = round($previous - $current, 2);

        if ($drop < $minDrop) {
            return null;
        }

        return [
            'event_id' => "score_drop:{$scores[0]->id}",
            'summary' => "Health score dropped by {$drop} points ({$previous} -> {$current})",
            'details' => ['previous' => $previous, 'current' => $current, 'drop' => $drop],
        ];
    }

    /**
     * @param  array<string, mixed>  $threshold
     * @return array{event_id: string, summary: string, details: array<string, mixed>}|null
     */
    private function checkNoCommits(Repository $repository, array $threshold): ?array
    {
        $maxDays = (float) ($threshold['days'] ?? 30);
        $days = RepositoryMetric::query()
            ->where('repository_id', $repository->id)
            ->where('metric_key', 'days_since_last_commit')
            ->where('window_days', 90)
            ->where('exclude_bots', true)
            ->value('value');

        if ($days === null || (float) $days < $maxDays) {
            return null;
        }

        return [
            'event_id' => 'no_commits:'.now()->format('Y-W'),
            'summary' => 'No commits for '.round((float) $days)." days (threshold: {$maxDays}d)",
            'details' => ['days_since_last_commit' => (float) $days, 'threshold_days' => $maxDays],
        ];
    }

    /**
     * @param  array<string, mixed>  $threshold
     * @return array{event_id: string, summary: string, details: array<string, mixed>}|null
     */
    private function checkResponseTime(Repository $repository, array $threshold): ?array
    {
        $maxHours = (float) ($threshold['hours'] ?? 72);
        $hours = RepositoryMetric::query()
            ->where('repository_id', $repository->id)
            ->where('metric_key', 'issue_first_response_median_hours')
            ->where('window_days', 90)
            ->where('exclude_bots', true)
            ->value('value');

        if ($hours === null || (float) $hours <= $maxHours) {
            return null;
        }

        return [
            'event_id' => 'resp_time:'.now()->format('Y-W'),
            'summary' => 'Median issue response time reached '.round((float) $hours, 1)."h (threshold: {$maxHours}h)",
            'details' => ['median_hours' => (float) $hours, 'threshold_hours' => $maxHours],
        ];
    }

    /**
     * @param  array<string, mixed>  $threshold
     * @return array{event_id: string, summary: string, details: array<string, mixed>}|null
     */
    private function checkBusFactor(Repository $repository, array $threshold): ?array
    {
        $minBus = (int) ($threshold['min_bus_factor'] ?? 2);
        $bf = RepositoryMetric::query()
            ->where('repository_id', $repository->id)
            ->where('metric_key', 'bus_factor')
            ->where('window_days', 90)
            ->where('exclude_bots', true)
            ->value('value');

        if ($bf === null || (int) $bf >= $minBus) {
            return null;
        }

        return [
            'event_id' => 'bus_factor:'.(int) $bf.':'.now()->format('Y-m'),
            'summary' => 'Bus factor fell to '.(int) $bf." (minimum: {$minBus})",
            'details' => ['bus_factor' => (int) $bf, 'min_bus_factor' => $minBus],
        ];
    }

    /** @return list<string> */
    private function dispatchChannels(AlertRule $rule, AlertEvent $event, bool $resolveDns): array
    {
        $sent = [];
        $channels = $rule->channels;
        $user = $rule->user;

        if ($user !== null && (in_array('in_app', $channels, true) || in_array('email', $channels, true))) {
            $sendEmail = in_array('email', $channels, true) && ! $rule->is_digest;
            $user->notify(new RepositoryAlertNotification($event, $sendEmail));
            if (in_array('in_app', $channels, true)) {
                $sent[] = 'in_app';
            }
            if ($sendEmail) {
                $sent[] = 'email';
            }
        }

        if ($rule->webhook_url !== null && $rule->webhook_url !== '') {
            try {
                $this->ssrfValidator->assertSafe($rule->webhook_url, $resolveDns);
                $body = match (true) {
                    in_array('slack', $channels, true) => ['text' => "[OpenSource Pulse] {$event->payload['repository']}: {$event->payload['summary']} — {$event->payload['report_url']}"],
                    in_array('discord', $channels, true) => ['content' => "[OpenSource Pulse] **{$event->payload['repository']}**: {$event->payload['summary']} — {$event->payload['report_url']}"],
                    default => $event->payload,
                };
                $json = (string) json_encode($body);
                $headers = ['Content-Type' => 'application/json', 'User-Agent' => 'OpenSourcePulse-Alerts/1.0'];
                if ($rule->webhook_secret !== null && $rule->webhook_secret !== '') {
                    $headers['X-Pulse-Signature-256'] = 'sha256='.hash_hmac('sha256', $json, $rule->webhook_secret);
                }

                Http::timeout(10)
                    ->withoutRedirecting()
                    ->withHeaders($headers)
                    ->withBody($json, 'application/json')
                    ->post($rule->webhook_url);

                foreach (['webhook', 'slack', 'discord'] as $ch) {
                    if (in_array($ch, $channels, true)) {
                        $sent[] = $ch;
                    }
                }
            } catch (Throwable) {
                // SSRF block or remote timeout safely absorbed without crashing queue worker
            }
        }

        return $sent;
    }
}
