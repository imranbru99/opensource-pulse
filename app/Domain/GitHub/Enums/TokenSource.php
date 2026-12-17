<?php

declare(strict_types=1);

namespace App\Domain\GitHub\Enums;

enum TokenSource: string
{
    case Installation = 'installation';
    case UserOAuth = 'user_oauth';
    case ServerPool = 'server_pool';
}
