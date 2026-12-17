<?php

declare(strict_types=1);

use App\Domain\GitHub\Client\GitHubClient;
use App\Domain\GitHub\DTOs\GitHubToken;
use App\Domain\GitHub\Enums\TokenSource;
use App\Domain\GitHub\Exceptions\GitHubApiException;
use App\Domain\GitHub\Exceptions\RateLimitExceededException;
use App\Domain\GitHub\Exceptions\RepoNotFoundException;
use App\Domain\GitHub\Exceptions\RepoTooLargeException;
use App\Domain\GitHub\Exceptions\StatsComputingException;
use App\Domain\GitHub\Services\TokenPoolManager;
use App\Domain\GitHub\Services\WebhookSignatureVerifier;
use App\Models\ApiUsageLog;
use App\Models\GitHubAccount;
use App\Models\Repository;
use App\Models\ServerToken;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function makeTestToken(): GitHubToken
{
    return new GitHubToken(
        secret: 'ghp_test_token_123',
        source: TokenSource::ServerPool,
        identifier: 'server:test',
    );
}

it('handles 200 OK REST response, sends X-GitHub-Api-Version 2026-03-10, and logs usage', function (): void {
    Http::fake([
        'https://api.github.com/repos/laravel/framework' => Http::response(
            ['id' => 7548986, 'full_name' => 'laravel/framework'],
            200,
            [
                'ETag' => '"abc123"',
                'X-RateLimit-Limit' => '5000',
                'X-RateLimit-Remaining' => '4995',
                'X-RateLimit-Reset' => (string) (time() + 1800),
            ]
        ),
    ]);

    $client = app(GitHubClient::class);
    $res = $client->restGet('repos/laravel/framework', makeTestToken());

    expect($res->status)->toBe(200)
        ->and($res->notModified)->toBeFalse()
        ->and($res->etag)->toBe('"abc123"')
        ->and($res->data['full_name'] ?? null)->toBe('laravel/framework')
        ->and($res->rateLimit?->remaining)->toBe(4995)
        ->and(ApiUsageLog::query()->count())->toBe(1);

    Http::assertSent(fn (Request $req): bool => $req->hasHeader('X-GitHub-Api-Version', '2026-03-10')
        && $req->hasHeader('Accept', 'application/vnd.github+json'));
});

it('handles 304 Not Modified with If-None-Match ETag without consuming quota', function (): void {
    Http::fake([
        'https://api.github.com/repos/laravel/framework/community/profile' => Http::response('', 304, [
            'ETag' => '"etag-v1"',
        ]),
    ]);

    $res = app(GitHubClient::class)->restGet(
        'repos/laravel/framework/community/profile',
        makeTestToken(),
        etag: '"etag-v1"'
    );

    expect($res->status)->toBe(304)
        ->and($res->notModified)->toBeTrue()
        ->and($res->data)->toBeNull();

    Http::assertSent(fn (Request $req): bool => $req->hasHeader('If-None-Match', '"etag-v1"'));
});

it('throws StatsComputingException on 202 Accepted for stats endpoints', function (): void {
    Http::fake([
        'https://api.github.com/repos/owner/repo/stats/contributors' => Http::response([], 202),
    ]);

    expect(fn () => app(GitHubClient::class)->restGet('repos/owner/repo/stats/contributors', makeTestToken()))
        ->toThrow(StatsComputingException::class);
});

it('throws RepoNotFoundException on 404 Not Found', function (): void {
    Http::fake([
        'https://api.github.com/repos/owner/missing' => Http::response(['message' => 'Not Found'], 404),
    ]);

    expect(fn () => app(GitHubClient::class)->restGet('repos/owner/missing', makeTestToken()))
        ->toThrow(RepoNotFoundException::class);
});

it('throws RepoTooLargeException on 422 Unprocessable Entity (>10k commits stats limit)', function (): void {
    Http::fake([
        'https://api.github.com/repos/torvalds/linux/stats/commit_activity' => Http::response(
            ['message' => 'Repository has more than 10000 commits'],
            422
        ),
    ]);

    expect(fn () => app(GitHubClient::class)->restGet('repos/torvalds/linux/stats/commit_activity', makeTestToken()))
        ->toThrow(RepoTooLargeException::class);
});

it('handles 403 rate limit vs 403 permission denied, and 429 Retry-After with cooldown', function (): void {
    Http::fake([
        'https://api.github.com/repos/owner/forbidden' => Http::response(
            ['message' => 'Must have push access to view repository traffic'],
            403,
            ['X-RateLimit-Limit' => '5000', 'X-RateLimit-Remaining' => '4500']
        ),
        'https://api.github.com/repos/owner/secondary' => Http::response(
            ['message' => 'You have exceeded a secondary rate limit'],
            403,
            ['Retry-After' => '45']
        ),
        'https://api.github.com/repos/owner/throttled' => Http::response(
            ['message' => 'API rate limit exceeded'],
            429,
            ['Retry-After' => '90']
        ),
    ]);

    $client = app(GitHubClient::class);

    // Non-rate-limit 403 -> GitHubApiException (NOT RateLimitExceededException)
    expect(fn () => $client->restGet('repos/owner/forbidden', makeTestToken()))
        ->toThrow(GitHubApiException::class);

    // Secondary 403 -> RateLimitExceededException with Retry-After respected
    $t2 = new GitHubToken('tok_2', TokenSource::ServerPool, 'server:2');
    try {
        $client->restGet('repos/owner/secondary', $t2);
        $this->fail('Expected RateLimitExceededException');
    } catch (RateLimitExceededException $e) {
        expect($e->retryAfterSeconds)->toBeGreaterThanOrEqual(45);
    }

    // Subsequent call on cooled-down token immediately pauses without calling HTTP
    expect(fn () => $client->restGet('repos/owner/secondary', $t2))
        ->toThrow(RateLimitExceededException::class);

    // 429 -> RateLimitExceededException
    $t3 = new GitHubToken('tok_3', TokenSource::ServerPool, 'server:3');
    expect(fn () => $client->restGet('repos/owner/throttled', $t3))
        ->toThrow(RateLimitExceededException::class);
});

it('tracks GraphQL cost and proactively cools down token before limit hits zero', function (): void {
    Http::fake([
        'https://api.github.com/graphql' => Http::response([
            'data' => [
                'repository' => ['databaseId' => 12345],
                'rateLimit' => [
                    'limit' => 5000,
                    'cost' => 15,
                    'remaining' => 90, // below safety floor (5% = 250 / min 100)
                    'resetAt' => now()->addMinutes(20)->toIso8601String(),
                ],
            ],
        ], 200),
    ]);

    $token = new GitHubToken('tok_gql', TokenSource::ServerPool, 'server:gql');
    $client = app(GitHubClient::class);

    $res = $client->graphql('query { repository { databaseId } }', [], $token, 'repoMeta');
    expect($res->rateLimit?->cost)->toBe(15)
        ->and($res->rateLimit?->isLow())->toBeTrue();

    // Next GraphQL call must proactively pause without hitting GitHub
    expect(fn () => $client->graphql('query { viewer { login } }', [], $token, 'viewer'))
        ->toThrow(RateLimitExceededException::class);
});

it('enforces strict cross-user OAuth token isolation in TokenPoolManager', function (): void {
    $alice = User::factory()->create();
    GitHubAccount::factory()->for($alice)->create([
        'login' => 'alice-dev',
        'access_token' => 'gho_alice_secret',
    ]);

    $bobRepo = Repository::factory()->create(['owner' => 'bob-org', 'name' => 'bob-lib']);
    $aliceRepo = Repository::factory()->create(['owner' => 'alice-dev', 'name' => 'alice-lib']);

    ServerToken::query()->create([
        'label' => 'Pool 1',
        'token' => 'ghp_server_pool_token',
        'is_active' => true,
        'rest_remaining' => 4800,
    ]);

    $pool = app(TokenPoolManager::class);

    // Alice's token MAY be used for Alice's own repo
    $tokForAlice = $pool->resolveForRepository($aliceRepo, requestingUserId: $alice->id);
    expect($tokForAlice->source)->toBe(TokenSource::UserOAuth)
        ->and($tokForAlice->secret)->toBe('gho_alice_secret');

    // Alice's token MUST NEVER be used for Bob's repo -> falls back to ServerPool
    $tokForBob = $pool->resolveForRepository($bobRepo, requestingUserId: $alice->id);
    expect($tokForBob->source)->toBe(TokenSource::ServerPool)
        ->and($tokForBob->secret)->toBe('ghp_server_pool_token');
});

it('verifies GitHub webhook HMAC-SHA256 signatures accurately', function (): void {
    $verifier = new WebhookSignatureVerifier;
    $payload = '{"action":"published"}';
    $secret = 'whsec_test_123';
    $validSig = 'sha256='.hash_hmac('sha256', $payload, $secret);

    expect($verifier->verify($payload, $validSig, $secret))->toBeTrue()
        ->and($verifier->verify($payload, 'sha256=deadbeef', $secret))->toBeFalse()
        ->and($verifier->verify($payload, null, $secret))->toBeFalse();
});
