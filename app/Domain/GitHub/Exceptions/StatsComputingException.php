<?php

declare(strict_types=1);

namespace App\Domain\GitHub\Exceptions;

final class StatsComputingException extends GitHubApiException
{
    public function __construct(?string $endpoint = null)
    {
        parent::__construct('GitHub statistics are still being compiled (HTTP 202).', 202, $endpoint);
    }
}
