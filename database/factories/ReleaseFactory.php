<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Release;
use App\Models\Repository;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Release>
 */
class ReleaseFactory extends Factory
{
    public function definition(): array
    {
        $major = fake()->numberBetween(1, 4);
        $minor = fake()->numberBetween(0, 12);
        $patch = fake()->numberBetween(0, 20);
        $tag = "v{$major}.{$minor}.{$patch}";

        return [
            'repository_id' => Repository::factory(),
            'github_id' => fake()->unique()->numberBetween(100000, 999999999),
            'tag_name' => $tag,
            'name' => "Release {$tag}",
            'source_type' => 'release',
            'is_semver' => true,
            'semver_major' => $major,
            'semver_minor' => $minor,
            'semver_patch' => $patch,
            'semver_prerelease' => null,
            'is_prerelease' => false,
            'is_draft' => false,
            'published_at' => now()->subDays(fake()->numberBetween(1, 180)),
            'body_markdown' => "## Highlights\n- Performance improvements\n- Bug fixes",
            'body_html_sanitized' => "<h2>Highlights</h2>\n<ul><li>Performance improvements</li><li>Bug fixes</li></ul>",
            'total_downloads' => fake()->numberBetween(100, 50000),
        ];
    }
}
