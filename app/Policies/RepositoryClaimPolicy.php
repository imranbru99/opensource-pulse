<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\RepositoryClaim;
use App\Models\User;

class RepositoryClaimPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, RepositoryClaim $claim): bool
    {
        return $user->isAdmin() || $claim->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, RepositoryClaim $claim): bool
    {
        return $user->isAdmin() || ($claim->user_id === $user->id && $claim->isActive());
    }

    public function delete(User $user, RepositoryClaim $claim): bool
    {
        return $user->isAdmin() || $claim->user_id === $user->id;
    }
}
