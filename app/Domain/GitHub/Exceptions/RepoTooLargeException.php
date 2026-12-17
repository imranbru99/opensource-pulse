<?php

declare(strict_types=1);

namespace App\Domain\GitHub\Exceptions;

final class RepoTooLargeException extends GitHubApiException
{
    public function __construct(?string $endpoint = null, string $message = 'GitHub endpoint returned 422 (repository too large / >10,000 commits).')
    {
        parent::__construct($message, 422, $endpoint);
    }
}
