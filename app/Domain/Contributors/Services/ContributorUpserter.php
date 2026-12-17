<?php

declare(strict_types=1);

namespace App\Domain\Contributors\Services;

use App\Models\Contributor;

final class ContributorUpserter
{
    public function __construct(
        private readonly BotDetector $botDetector,
    ) {}

    /**
     * Upserts a GitHub contributor without ever storing email PII.
     *
     * @param  array<string, mixed>|null  $actor
     */
    public function upsertFromGraphQlActor(?array $actor): ?Contributor
    {
        if ($actor === null) {
            return null;
        }

        $login = isset($actor['login']) ? (string) $actor['login'] : null;
        $githubId = isset($actor['databaseId']) ? (int) $actor['databaseId'] : null;
        $typeName = isset($actor['__typename']) ? (string) $actor['__typename'] : null;

        if ($githubId === null && ($login === null || $login === '')) {
            return null;
        }

        $isBot = $this->botDetector->isBot($login, $typeName);

        if ($githubId !== null) {
            $existing = Contributor::query()->where('github_id', $githubId)->first();
            if ($existing !== null) {
                if (! $existing->is_anonymized) {
                    $existing->forceFill([
                        'login' => $login ?? $existing->login,
                        'display_name' => isset($actor['name']) ? (string) $actor['name'] : $existing->display_name,
                        'avatar_url' => isset($actor['avatarUrl']) ? (string) $actor['avatarUrl'] : $existing->avatar_url,
                        'company' => isset($actor['company']) ? trim((string) $actor['company'], " \t\n\r\0\x0B@") : $existing->company,
                        'is_bot' => $isBot,
                    ])->save();
                }

                return $existing;
            }

            return Contributor::query()->create([
                'github_id' => $githubId,
                'login' => $login,
                'display_name' => isset($actor['name']) ? (string) $actor['name'] : null,
                'avatar_url' => isset($actor['avatarUrl']) ? (string) $actor['avatarUrl'] : null,
                'company' => isset($actor['company']) ? trim((string) $actor['company'], " \t\n\r\0\x0B@") : null,
                'is_bot' => $isBot,
            ]);
        }

        return Contributor::query()->firstOrCreate(
            ['login' => $login, 'github_id' => null],
            [
                'display_name' => isset($actor['name']) ? (string) $actor['name'] : null,
                'avatar_url' => isset($actor['avatarUrl']) ? (string) $actor['avatarUrl'] : null,
                'is_bot' => $isBot,
            ]
        );
    }
}
