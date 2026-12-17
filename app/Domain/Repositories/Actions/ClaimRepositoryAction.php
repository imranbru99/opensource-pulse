<?php

declare(strict_types=1);

namespace App\Domain\Repositories\Actions;

use App\Domain\GitHub\Client\GitHubClient;
use App\Domain\GitHub\DTOs\GitHubToken;
use App\Domain\GitHub\Enums\TokenSource;
use App\Domain\Repositories\Enums\SyncTier;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Repository;
use App\Models\RepositoryClaim;
use App\Models\User;
use RuntimeException;

final class ClaimRepositoryAction
{
    public function __construct(
        private readonly GitHubClient $client,
    ) {}

    public function execute(Repository $repository, User $user): RepositoryClaim
    {
        $account = $user->githubAccount;
        if ($account === null || ! $account->hasActiveToken() || ! is_string($account->access_token)) {
            throw new RuntimeException('An active GitHub OAuth connection is required to verify repository permissions.');
        }

        $token = new GitHubToken(
            secret: $account->access_token,
            source: TokenSource::UserOAuth,
            identifier: 'user:'.$user->id,
            ownerUserId: $user->id,
        );

        $permission = $this->client->fetchCollaboratorPermission(
            owner: $repository->owner,
            repo: $repository->name,
            username: $account->login,
            token: $token,
        );

        if (! in_array($permission, ['admin', 'maintain'], true)) {
            throw new RuntimeException('GitHub verified permission must be admin or maintain to claim this repository.');
        }

        $claim = RepositoryClaim::query()->updateOrCreate(
            ['repository_id' => $repository->id, 'user_id' => $user->id],
            [
                'permission_level' => $permission,
                'verified_at' => now(),
                'last_verified_at' => now(),
                'revoked_at' => null,
            ]
        );

        if ($user->role === UserRole::User) {
            $user->forceFill(['role' => UserRole::Maintainer])->save();
        }

        $repository->forceFill(['sync_tier' => SyncTier::Hot])->save();

        AuditLog::record('repository.claimed', $repository, new: ['user_id' => $user->id, 'permission' => $permission], actorId: $user->id);

        return $claim;
    }
}
