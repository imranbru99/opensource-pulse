<?php

declare(strict_types=1);

namespace App\Domain\GitHub\Exceptions;

final class RateLimitExceededException extends GitHubApiException
{
    public function __construct(
        public readonly int $retryAfterSeconds,
        string $message = 'GitHub API rate limit reached; job must be rescheduled.',
        int $statusCode = 429,
        ?string $endpoint = null,
    ) {
        parent::__construct($message, $statusCode, $endpoint);
    }
}
