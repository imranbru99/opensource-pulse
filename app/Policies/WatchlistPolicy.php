<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\Watchlist;

class WatchlistPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Watchlist $watchlist): bool
    {
        return $user->isAdmin() || $watchlist->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Watchlist $watchlist): bool
    {
        return $user->isAdmin() || $watchlist->user_id === $user->id;
    }

    public function delete(User $user, Watchlist $watchlist): bool
    {
        return $user->isAdmin() || $watchlist->user_id === $user->id;
    }
}
