<?php

declare(strict_types=1);

namespace App\Domain\GitHub\Client;

use App\Domain\GitHub\DTOs\GitHubGraphQLResponse;
use App\Domain\GitHub\DTOs\GitHubRestResponse;
use App\Domain\GitHub\DTOs\GitHubToken;
use App\Domain\GitHub\DTOs\RateLimitState;
use App\Domain\GitHub\Exceptions\GitHubApiException;
use App\Domain\GitHub\Exceptions\RateLimitExceededException;
use App\Domain\GitHub\Exceptions\RepoNotFoundException;
use App\Domain\GitHub\Exceptions\RepoTooLargeException;
use App\Domain\GitHub\Exceptions\StatsComputingException;
use App\Domain\GitHub\Services\RateLimitBudgeter;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * Single authoritative GitHub API client.
 * All GitHub GraphQL and REST requests across the application MUST flow through this service.
 */
final class GitHubClient
{
    public function __construct(
        private readonly RateLimitBudgeter $budgeter,
    ) {}

    /**
     * @param  array<string, scalar|null>  $query
     */
    public function restGet(
        string $path,
        GitHubToken $token,
        array $query = [],
        ?string $etag = null,
        ?int $repositoryId = null,
        int $attempt = 1,
    ): GitHubRestResponse {
        $this->guardCooldown($token, 'rest', $path);

        $url = rtrim((string) config('pulse.github.api_url'), '/').'/'.ltrim($path, '/');
        $request = $this->baseRequest($token);

        if ($etag !== null && $etag !== '') {
            $request = $request->withHeaders(['If-None-Match' => $etag]);
        }

        $start = hrtime(true);
        $response = $request->get($url, $query);
        $durationMs = (int) round((hrtime(true) - $start) / 1_000_000);

        $status = $response->status();
        $rateLimit = $status === 304 ? null : $this->parseRestRateLimit($response);

        $this->budgeter->recordUsage(
            token: $token,
            apiType: 'rest',
            endpoint: $path,
            httpStatus: $status,
            durationMs: $durationMs,
            rateLimit: $rateLimit,
            repositoryId: $repositoryId,
        );

        if ($status === 304) {
            return new GitHubRestResponse(
                status: 304,
                data: null,
                etag: $response->header('ETag') ?: $etag,
                lastModified: $response->header('Last-Modified') ?: null,
                notModified: true,
                rateLimit: null,
            );
        }

        if ($status === 202) {
            throw new StatsComputingException($path);
        }

        if ($status === 404 || $status === 410) {
            throw new RepoNotFoundException($path);
        }

        if ($status === 422) {
            throw new RepoTooLargeException($path, (string) ($response->json('message') ?? 'Unprocessable entity (422).'));
        }

        if ($status === 429 || ($status === 403 && $this->isRateLimitResponse($response, $rateLimit))) {
            $retryAfter = $this->resolveRetryAfter($response, $rateLimit, $attempt);
            $this->budgeter->markCooldown($token, 'rest', $retryAfter);
            throw new RateLimitExceededException($retryAfter, (string) ($response->json('message') ?? 'Rate limit exceeded'), $status, $path);
        }

        if ($status === 403) {
            throw new GitHubApiException((string) ($response->json('message') ?? 'Forbidden (403).'), 403, $path);
        }

        if (! $response->successful()) {
            throw new GitHubApiException("GitHub REST error HTTP {$status} on {$path}.", $status, $path);
        }

        /** @var array<string, mixed>|list<mixed>|null $decoded */
        $decoded = $response->json();

        return new GitHubRestResponse(
            status: $status,
            data: is_array($decoded) ? $decoded : null,
            etag: $response->header('ETag') ?: null,
            lastModified: $response->header('Last-Modified') ?: null,
            notModified: false,
            rateLimit: $rateLimit,
        );
    }

    /**
     * @param  array<string, mixed>  $variables
     */
    public function graphql(
        string $query,
        array $variables,
        GitHubToken $token,
        string $operationName = 'graphql',
        ?int $repositoryId = null,
        int $attempt = 1,
    ): GitHubGraphQLResponse {
        $this->guardCooldown($token, 'graphql', $operationName);

        $url = (string) config('pulse.github.graphql_url', 'https://api.github.com/graphql');
        $start = hrtime(true);
        $response = $this->baseRequest($token)->post($url, [
            'query' => $query,
            'variables' => $variables,
        ]);
        $durationMs = (int) round((hrtime(true) - $start) / 1_000_000);
        $status = $response->status();

        $rateLimit = $this->parseGraphQlRateLimit($response) ?? $this->parseRestRateLimit($response);

        $this->budgeter->recordUsage(
            token: $token,
            apiType: 'graphql',
            endpoint: "graphql:{$operationName}",
            httpStatus: $status,
            durationMs: $durationMs,
            rateLimit: $rateLimit,
            repositoryId: $repositoryId,
        );

        if ($status === 429 || ($status === 403 && $this->isRateLimitResponse($response, $rateLimit))) {
            $retryAfter = $this->resolveRetryAfter($response, $rateLimit, $attempt);
            $this->budgeter->markCooldown($token, 'graphql', $retryAfter);
            throw new RateLimitExceededException($retryAfter, 'GitHub GraphQL rate limit hit.', $status, $operationName);
        }

        if ($status === 404) {
            throw new RepoNotFoundException($operationName);
        }

        if (! $response->successful()) {
            throw new GitHubApiException("GitHub GraphQL HTTP {$status} on {$operationName}.", $status, $operationName);
        }

        /** @var array<string, mixed> $body */
        $body = is_array($response->json()) ? $response->json() : [];
        /** @var list<array<string, mixed>> $errors */
        $errors = isset($body['errors']) && is_array($body['errors']) ? array_values($body['errors']) : [];

        foreach ($errors as $error) {
            $type = (string) ($error['type'] ?? '');
            if ($type === 'RATE_LIMITED') {
                $retryAfter = $this->resolveRetryAfter($response, $rateLimit, $attempt);
                $this->budgeter->markCooldown($token, 'graphql', $retryAfter);
                throw new RateLimitExceededException($retryAfter, (string) ($error['message'] ?? 'GraphQL RATE_LIMITED'), 429, $operationName);
            }
            if ($type === 'NOT_FOUND') {
                throw new RepoNotFoundException($operationName);
            }
        }

        /** @var array<string, mixed> $data */
        $data = isset($body['data']) && is_array($body['data']) ? $body['data'] : [];

        return new GitHubGraphQLResponse(
            data: $data,
            errors: $errors,
            rateLimit: $rateLimit,
        );
    }

    /**
     * Convenience wrapper to check a user's repository permission (allowed synchronously on Maintainer claim).
     */
    public function fetchCollaboratorPermission(string $owner, string $repo, string $username, GitHubToken $token): ?string
    {
        try {
            $res = $this->restGet("repos/{$owner}/{$repo}/collaborators/{$username}/permission", $token);

            if (is_array($res->data) && isset($res->data['permission'])) {
                return (string) $res->data['permission'];
            }

            return null;
        } catch (RepoNotFoundException|GitHubApiException) {
            return null;
        }
    }

    private function baseRequest(GitHubToken $token): PendingRequest
    {
        return Http::timeout(25)
            ->connectTimeout(10)
            ->withHeaders([
                'Authorization' => "Bearer {$token->secret}",
                'Accept' => 'application/vnd.github+json',
                'X-GitHub-Api-Version' => (string) config('pulse.github.api_version', '2026-03-10'),
                'User-Agent' => (string) config('pulse.github.user_agent', 'OpenSourcePulse/1.0'),
            ]);
    }

    private function guardCooldown(GitHubToken $token, string $apiType, string $endpoint): void
    {
        if ($this->budgeter->isCoolingDown($token, $apiType)) {
            $remaining = $this->budgeter->cooldownSecondsRemaining($token, $apiType);
            throw new RateLimitExceededException(
                retryAfterSeconds: max(5, $remaining),
                message: "Token {$token->identifier} is in proactive {$apiType} rate-limit cooldown.",
                statusCode: 429,
                endpoint: $endpoint,
            );
        }
    }

    private function parseRestRateLimit(Response $response): ?RateLimitState
    {
        $limitHeader = $response->header('X-RateLimit-Limit');
        $remainingHeader = $response->header('X-RateLimit-Remaining');

        if ($limitHeader === '' || $remainingHeader === '') {
            return null;
        }

        $resetHeader = $response->header('X-RateLimit-Reset');

        return new RateLimitState(
            limit: (int) $limitHeader,
            remaining: (int) $remainingHeader,
            resetAt: $resetHeader !== '' ? Carbon::createFromTimestamp((int) $resetHeader) : null,
            cost: 1,
        );
    }

    private function parseGraphQlRateLimit(Response $response): ?RateLimitState
    {
        $rl = $response->json('data.rateLimit');
        if (! is_array($rl) || ! isset($rl['remaining'], $rl['limit'])) {
            return null;
        }

        return new RateLimitState(
            limit: (int) $rl['limit'],
            remaining: (int) $rl['remaining'],
            resetAt: isset($rl['resetAt']) ? Carbon::parse((string) $rl['resetAt']) : null,
            cost: (int) ($rl['cost'] ?? 1),
        );
    }

    private function isRateLimitResponse(Response $response, ?RateLimitState $rateLimit): bool
    {
        if ($response->header('Retry-After') !== '') {
            return true;
        }

        if ($rateLimit !== null && $rateLimit->remaining === 0) {
            return true;
        }

        $message = strtolower((string) $response->json('message', ''));

        return str_contains($message, 'rate limit') || str_contains($message, 'secondary rate');
    }

    private function resolveRetryAfter(Response $response, ?RateLimitState $rateLimit, int $attempt): int
    {
        $retryAfterHeader = $response->header('Retry-After');
        if ($retryAfterHeader !== '' && ctype_digit($retryAfterHeader)) {
            return $this->budgeter->computeBackoffSeconds($attempt, (int) $retryAfterHeader);
        }

        if ($rateLimit !== null && $rateLimit->resetAt !== null) {
            return $this->budgeter->computeBackoffSeconds($attempt, $rateLimit->secondsUntilReset());
        }

        return $this->budgeter->computeBackoffSeconds($attempt);
    }
}
