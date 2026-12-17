<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case User = 'user';
    case Maintainer = 'maintainer';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::User => __('pulse.roles.user'),
            self::Maintainer => __('pulse.roles.maintainer'),
            self::Admin => __('pulse.roles.admin'),
        };
    }

    public function isAdmin(): bool
    {
        return $this === self::Admin;
    }

    public function canAccessAppPanel(): bool
    {
        return true;
    }
}
