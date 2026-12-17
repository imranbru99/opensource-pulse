<?php

declare(strict_types=1);

namespace App\Domain\Repositories\Enums;

enum Visibility: string
{
    case Public = 'public';
    case Private = 'private';
}
