<?php

declare(strict_types=1);

namespace App\Domain\GitHub\Services;

use App\Domain\GitHub\DTOs\GitHubToken;
use App\Domain\GitHub\Enums\TokenSource;
use App\Domain\GitHub\Exceptions\RateLimitExceededException;
use App\Models\GitHubAccount;
use App\Models\GitHubInstallation;
use App\Models\Repository;
use App\Models\ServerToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Resolves GitHub tokens in strict security precedence order:
 * 1. GitHub App installation token (if installed for the repository)
 * 2. Owner's OAuth token (STRICTLY scoped to that owner's own work; never lent cross-user)
 * 3. Admin server token pool (public repositories only)
 */
final class TokenPoolManager
{
    public function __construct(
        private readonly RateLimitBudgeter $budgeter,
        private readonly GitHubAppJwtService $jwtService,
    ) {}

    public function resolveForRepository(
        ?Repository $repository = null,
        ?int $requestingUserId = null,
        string $apiType = 'rest',
        bool $allowServerPool = true,
    ): GitHubToken {
        // 1. GitHub App Installation Token
        if ($repository !== null && $repository->github_installation_id !== null) {
            $installation = $repository->installation;
            if ($installation !== null && $installation->isActive()) {
                $instToken = $this->getInstallationToken($installation);
                if (! $this->budgeter->isCoolingDown($instToken, $apiType)) {
                    return $instToken;
                }
            }
        }

        // 2. Requesting User's OAuth Token (strictly isolated to that user's own repositories/claims)
        if ($requestingUserId !== null) {
            $isOwnOrClaimed = $repository === null || $this->userMayUseOwnTokenForRepo($requestingUserId, $repository);

            if ($isOwnOrClaimed) {
                $account = GitHubAccount::query()
                    ->where('user_id', $requestingUserId)
                    ->whereNull('revoked_at')
                    ->first();

                if ($account !== null && $account->hasActiveToken() && is_string($account->access_token)) {
                    $userToken = new GitHubToken(
                        secret: $account->access_token,
                        source: TokenSource::UserOAuth,
                        identifier: 'user:'.$account->user_id,
                        ownerUserId: $account->user_id,
                    );

                    if (! $this->budgeter->isCoolingDown($userToken, $apiType)) {
                        return $userToken;
                    }
                }
            }
        }

        // 3. Server Token Pool (NEVER used for private repositories)
        if ($allowServerPool && ($repository === null || ! $repository->isPrivate())) {
            $column = $apiType === 'graphql' ? 'graphql_remaining' : 'rest_remaining';
            $tokens = ServerToken::query()
                ->where('is_active', true)
                ->orderByRaw("COALESCE({$column}, 5000) DESC")
                ->get();

            $minCooldown = null;
            foreach ($tokens as $serverToken) {
                $candidate = new GitHubToken(
                    secret: $serverToken->token,
                    source: TokenSource::ServerPool,
                    identifier: 'server:'.$serverToken->id,
                    serverTokenId: $serverToken->id,
                );

                if (! $this->budgeter->isCoolingDown($candidate, $apiType)) {
                    return $candidate;
                }

                $cd = $this->budgeter->cooldownSecondsRemaining($candidate, $apiType);
                $minCooldown = $minCooldown === null ? $cd : min($minCooldown, $cd);
            }

            if ($minCooldown !== null && $minCooldown > 0) {
                throw new RateLimitExceededException(
                    retryAfterSeconds: $minCooldown,
                    message: 'All configured GitHub server pool tokens are currently cooling down.',
                );
            }
        }

        throw new RuntimeException('No authorized GitHub token is available for this repository.');
    }

    /**
     * Hard invariant: User A's OAuth token can ONLY be used for repositories owned by User A's
     * GitHub login or explicitly claimed by User A.
     */
    private function userMayUseOwnTokenForRepo(int $userId, Repository $repository): bool
    {
        $account = GitHubAccount::query()->where('user_id', $userId)->first();
        if ($account !== null && strcasecmp($account->login, $repository->owner) === 0) {
            return true;
        }

        return $repository->claims()
            ->where('user_id', $userId)
            ->whereNull('revoked_at')
            ->exists();
    }

    private function getInstallationToken(GitHubInstallation $installation): GitHubToken
    {
        $cacheKey = "gh:installation_token:{$installation->installation_id}";
        $secret = Cache::remember($cacheKey, 2700, function () use ($installation): string {
            $jwt = $this->jwtService->createJwt();
            $baseUrl = rtrim((string) config('pulse.github.api_url'), '/');

            $response = Http::withHeaders([
                'Authorization' => "Bearer {$jwt}",
                'Accept' => 'application/vnd.github+json',
                'X-GitHub-Api-Version' => (string) config('pulse.github.api_version', '2026-03-10'),
                'User-Agent' => (string) config('pulse.github.user_agent', 'OpenSourcePulse/1.0'),
            ])->post("{$baseUrl}/app/installations/{$installation->installation_id}/access_tokens");

            if (! $response->successful()) {
                throw new RuntimeException("Failed to mint GitHub installation token (HTTP {$response->status()}).");
            }

            return (string) $response->json('token');
        });

        return new GitHubToken(
            secret: (string) $secret,
            source: TokenSource::Installation,
            identifier: 'installation:'.$installation->installation_id,
        );
    }
}
