<?php

declare(strict_types=1);

namespace App\Domain\Contributors\Services;

final class BotDetector
{
    public function isBot(?string $login, ?string $typeName = null): bool
    {
        if ($typeName !== null && strcasecmp($typeName, 'Bot') === 0) {
            return true;
        }

        if ($login === null || $login === '') {
            return false;
        }

        $normalized = strtolower(trim($login));
        if (str_ends_with($normalized, '[bot]')) {
            return true;
        }

        /** @var list<string> $knownBots */
        $knownBots = config('pulse.scoring.known_bots', []);

        return in_array($normalized, array_map('strtolower', $knownBots), true);
    }
}
