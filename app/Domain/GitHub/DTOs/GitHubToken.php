<?php

declare(strict_types=1);

namespace App\Domain\GitHub\DTOs;

use App\Domain\GitHub\Enums\TokenSource;

final readonly class GitHubToken
{
    public function __construct(
        public string $secret,
        public TokenSource $source,
        public string $identifier,
        public ?int $ownerUserId = null,
        public ?int $serverTokenId = null,
    ) {}

    public function tokenHash(): string
    {
        return hash('sha256', $this->secret);
    }
}
