<?php

declare(strict_types=1);

namespace App\Domain\GitHub\DTOs;

final readonly class GitHubRestResponse
{
    /**
     * @param  array<string, mixed>|list<mixed>|null  $data
     */
    public function __construct(
        public int $status,
        public ?array $data,
        public ?string $etag,
        public ?string $lastModified,
        public bool $notModified,
        public ?RateLimitState $rateLimit,
    ) {}
}
