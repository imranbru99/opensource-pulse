<?php

declare(strict_types=1);

namespace App\Domain\GitHub\Exceptions;

final class RepoNotFoundException extends GitHubApiException
{
    public function __construct(?string $endpoint = null)
    {
        parent::__construct('GitHub resource not found or inaccessible (HTTP 404).', 404, $endpoint);
    }
}
