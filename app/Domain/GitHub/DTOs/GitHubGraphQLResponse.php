<?php

declare(strict_types=1);

namespace App\Domain\GitHub\DTOs;

final readonly class GitHubGraphQLResponse
{
    /**
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $errors
     */
    public function __construct(
        public array $data,
        public array $errors,
        public ?RateLimitState $rateLimit,
    ) {}
}
