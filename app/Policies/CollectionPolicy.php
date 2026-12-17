<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Collection;
use App\Models\User;

class CollectionPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Collection $collection): bool
    {
        if ($collection->is_public) {
            return true;
        }

        return $user !== null && ($user->isAdmin() || $collection->user_id === $user->id);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Collection $collection): bool
    {
        return $user->isAdmin() || $collection->user_id === $user->id;
    }

    public function delete(User $user, Collection $collection): bool
    {
        return $user->isAdmin() || $collection->user_id === $user->id;
    }
}
