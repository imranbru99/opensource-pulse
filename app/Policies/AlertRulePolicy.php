<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AlertRule;
use App\Models\User;

class AlertRulePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, AlertRule $rule): bool
    {
        return $user->isAdmin() || $rule->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, AlertRule $rule): bool
    {
        return $user->isAdmin() || $rule->user_id === $user->id;
    }

    public function delete(User $user, AlertRule $rule): bool
    {
        return $user->isAdmin() || $rule->user_id === $user->id;
    }
}
