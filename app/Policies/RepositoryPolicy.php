<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Repository;
use App\Models\User;

class RepositoryPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Repository $repository): bool
    {
        if ($repository->is_opted_out) {
            return $user !== null && $user->isAdmin();
        }

        if (! $repository->isPrivate()) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $repository->claims()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->exists();
    }

    public function viewPrivateInsights(User $user, Repository $repository): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $repository->claims()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->exists();
    }

    public function triggerSync(User $user, Repository $repository): bool
    {
        return $this->view($user, $repository);
    }

    public function update(User $user, Repository $repository): bool
    {
        return $this->viewPrivateInsights($user, $repository);
    }

    public function delete(User $user, Repository $repository): bool
    {
        return $user->isAdmin();
    }
}
