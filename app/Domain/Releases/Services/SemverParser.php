<?php

declare(strict_types=1);

namespace App\Domain\Releases\Services;

use App\Domain\Releases\DTOs\SemverParts;

final class SemverParser
{
    public function parse(string $tag): SemverParts
    {
        $clean = ltrim(trim($tag), 'vV');

        if (preg_match('/^(\d+)\.(\d+)\.(\d+)(?:-([0-9A-Za-z.-]+))?(?:\+([0-9A-Za-z.-]+))?$/', $clean, $m) === 1) {
            return new SemverParts(
                isSemver: true,
                major: (int) $m[1],
                minor: (int) $m[2],
                patch: (int) $m[3],
                prerelease: isset($m[4]) && $m[4] !== '' ? $m[4] : null,
            );
        }

        return new SemverParts(isSemver: false);
    }
}
