<?php

declare(strict_types=1);

namespace App\Domain\Repositories\Services;

use InvalidArgumentException;

final class RepositoryIdentifierParser
{
    /**
     * Parses `owner/repo` or `https://github.com/owner/repo(.git)` into `['owner' => ..., 'name' => ..., 'full_name' => ...]`.
     *
     * @return array{owner: string, name: string, full_name: string}
     */
    public function parse(string $input): array
    {
        $trimmed = trim($input);

        if (preg_match('#^https?://(?:www\.)?github\.com/([A-Za-z0-9_.-]+)/([A-Za-z0-9_.-]+?)(?:\.git)?(?:/.*)?$#i', $trimmed, $m) === 1) {
            $owner = $m[1];
            $name = $m[2];
        } elseif (preg_match('#^([A-Za-z0-9_.-]+)/([A-Za-z0-9_.-]+?)(?:\.git)?$#', $trimmed, $m) === 1) {
            $owner = $m[1];
            $name = $m[2];
        } else {
            throw new InvalidArgumentException('Invalid GitHub repository identifier. Use owner/repo or a https://github.com/owner/repo URL.');
        }

        if ($owner === '.' || $owner === '..' || $name === '.' || $name === '..') {
            throw new InvalidArgumentException('Invalid repository owner or name.');
        }

        return [
            'owner' => $owner,
            'name' => $name,
            'full_name' => "{$owner}/{$name}",
        ];
    }
}
