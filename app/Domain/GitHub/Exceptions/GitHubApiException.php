<?php

declare(strict_types=1);

namespace App\Domain\GitHub\Exceptions;

use RuntimeException;

class GitHubApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        public readonly ?string $endpoint = null,
    ) {
        parent::__construct($message, $statusCode);
    }
}
