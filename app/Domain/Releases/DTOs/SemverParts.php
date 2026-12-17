<?php

declare(strict_types=1);

namespace App\Domain\Releases\DTOs;

final readonly class SemverParts
{
    public function __construct(
        public bool $isSemver,
        public ?int $major = null,
        public ?int $minor = null,
        public ?int $patch = null,
        public ?string $prerelease = null,
    ) {}
}
