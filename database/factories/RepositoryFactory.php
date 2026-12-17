<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Repositories\Enums\SyncTier;
use App\Domain\Repositories\Enums\Visibility;
use App\Models\Repository;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Repository>
 */
class RepositoryFactory extends Factory
{
    public function definition(): array
    {
        $owner = fake()->unique()->slug(1);
        $name = fake()->unique()->slug(2);

        return [
            'github_id' => fake()->unique()->numberBetween(10000, 999999999),
            'owner' => $owner,
            'name' => $name,
            'full_name' => "{$owner}/{$name}",
            'description' => fake()->sentence(12),
            'homepage_url' => fake()->url(),
            'language' => fake()->randomElement(['PHP', 'TypeScript', 'Rust', 'Go', 'Python']),
            'license_spdx' => fake()->randomElement(['MIT', 'Apache-2.0', 'BSD-3-Clause']),
            'license_name' => 'MIT License',
            'topics' => ['open-source', 'developer-tools'],
            'stars_count' => fake()->numberBetween(50, 45000),
            'forks_count' => fake()->numberBetween(5, 5000),
            'watchers_count' => fake()->numberBetween(10, 1200),
            'open_issues_count' => fake()->numberBetween(2, 120),
            'open_prs_count' => fake()->numberBetween(0, 30),
            'default_branch' => 'main',
            'is_archived' => false,
            'is_fork' => false,
            'visibility' => Visibility::Public,
            'sync_tier' => SyncTier::Warm,
            'is_featured' => false,
            'is_opted_out' => false,
            'stats_fallback' => false,
            'hygiene_flags' => [
                'readme' => true,
                'license' => true,
                'contributing' => true,
                'code_of_conduct' => true,
                'security_policy' => true,
                'issue_template' => true,
                'pr_template' => true,
                'ci_workflows' => true,
            ],
            'github_created_at' => now()->subYears(3),
            'github_pushed_at' => now()->subDays(2),
            'tracking_started_at' => now()->subDays(30),
            'last_viewed_at' => now()->subHours(2),
            'last_synced_at' => now()->subHour(),
            'next_sync_at' => now()->addHours(23),
        ];
    }

    public function private(): static
    {
        return $this->state(fn (): array => ['visibility' => Visibility::Private]);
    }

    public function archived(): static
    {
        return $this->state(fn (): array => ['is_archived' => true]);
    }

    public function optedOut(): static
    {
        return $this->state(fn (): array => ['is_opted_out' => true]);
    }

    public function featured(): static
    {
        return $this->state(fn (): array => ['is_featured' => true, 'sync_tier' => SyncTier::Hot]);
    }
}
