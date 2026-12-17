<?php

declare(strict_types=1);

namespace App\Domain\GitHub\Services;

final class WebhookSignatureVerifier
{
    public function verify(string $rawPayload, ?string $signatureHeader, ?string $secret = null): bool
    {
        $secret ??= (string) config('pulse.github.webhook_secret');

        if ($secret === '' || $signatureHeader === null || ! str_starts_with($signatureHeader, 'sha256=')) {
            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $rawPayload, $secret);

        return hash_equals($expected, $signatureHeader);
    }
}
