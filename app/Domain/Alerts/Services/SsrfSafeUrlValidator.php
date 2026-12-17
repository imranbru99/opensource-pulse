<?php

declare(strict_types=1);

namespace App\Domain\Alerts\Services;

use InvalidArgumentException;

/**
 * Blocks SSRF on user-supplied webhook URLs (generic webhook, Slack, Discord).
 * Enforces HTTPS, resolves host IPs, and rejects loopback, RFC1918 private,
 * link-local (AWS/GCP metadata 169.254.169.254), multicast, and ULA ranges.
 */
final class SsrfSafeUrlValidator
{
    public function assertSafe(string $url, bool $resolveDns = true): void
    {
        $parts = parse_url(trim($url));
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            throw new InvalidArgumentException('Invalid webhook URL.');
        }

        if (strtolower($parts['scheme']) !== 'https') {
            throw new InvalidArgumentException('Webhook URLs must use HTTPS.');
        }

        $host = strtolower($parts['host']);
        if (in_array($host, ['localhost', 'localhost.localdomain', 'metadata.google.internal'], true) || str_ends_with($host, '.internal') || str_ends_with($host, '.local')) {
            throw new InvalidArgumentException('Webhook host is blocked (internal/local hostname).');
        }

        // If host is directly an IP literal, validate immediately
        $trimmedHost = trim($host, '[]');
        if (filter_var($trimmedHost, FILTER_VALIDATE_IP) !== false) {
            if (! $this->isPublicIp($trimmedHost)) {
                throw new InvalidArgumentException('Webhook IP address is private or reserved.');
            }

            return;
        }

        if (! $resolveDns) {
            return;
        }

        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        if (! is_array($records) || $records === []) {
            throw new InvalidArgumentException('Webhook hostname could not be resolved.');
        }

        foreach ($records as $rec) {
            $ip = $rec['ip'] ?? $rec['ipv6'] ?? null;
            if (is_string($ip) && ! $this->isPublicIp($ip)) {
                throw new InvalidArgumentException('Webhook hostname resolves to a private or reserved IP address.');
            }
        }
    }

    public function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }
}
