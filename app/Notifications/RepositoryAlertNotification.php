<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\AlertEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RepositoryAlertNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly AlertEvent $event,
        public readonly bool $sendEmail = true,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $this->sendEmail ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $repoName = (string) ($this->event->payload['repository'] ?? 'repository');
        $summary = (string) ($this->event->payload['summary'] ?? 'Repository health alert triggered.');
        $rule = $this->event->rule;
        $unsubscribeUrl = $rule !== null ? route('alerts.unsubscribe', ['token' => $rule->unsubscribe_token]) : url('/');

        return (new MailMessage)
            ->subject("[OpenSource Pulse] {$repoName}: {$summary}")
            ->line($summary)
            ->action('View Repository Report', (string) ($this->event->payload['report_url'] ?? url('/')))
            ->line("Unsubscribe from this alert: {$unsubscribeUrl}");
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return $this->event->payload;
    }
}
