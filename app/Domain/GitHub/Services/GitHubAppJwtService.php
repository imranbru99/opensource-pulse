<?php

declare(strict_types=1);

namespace App\Domain\GitHub\Services;

use RuntimeException;

/**
 * Generates RS256 GitHub App JWTs using native PHP OpenSSL (zero external JWT library required).
 */
final class GitHubAppJwtService
{
    public function createJwt(?string $appId = null, ?string $privateKeyPem = null): string
    {
        $appId ??= (string) config('pulse.github.app_id');
        $privateKeyPem ??= (string) config('pulse.github.app_private_key');

        if ($appId === '' || $privateKeyPem === '') {
            throw new RuntimeException('GitHub App ID or private key is not configured.');
        }

        $now = time();
        $header = $this->base64UrlEncode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $payload = $this->base64UrlEncode((string) json_encode([
            'iat' => $now - 60,
            'exp' => $now + 540, // max 10 minutes per GitHub spec
            'iss' => $appId,
        ]));

        $signingInput = "{$header}.{$payload}";
        $signature = '';
        $normalizedKey = str_replace('\n', "\n", $privateKeyPem);

        if (! openssl_sign($signingInput, $signature, $normalizedKey, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Unable to sign GitHub App JWT with configured private key.');
        }

        return "{$signingInput}.".$this->base64UrlEncode($signature);
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
