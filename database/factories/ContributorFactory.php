<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Contributor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contributor>
 */
class ContributorFactory extends Factory
{
    public function definition(): array
    {
        $login = fake()->unique()->userName();

        return [
            'github_id' => fake()->unique()->numberBetween(1000, 99999999),
            'login' => $login,
            'display_name' => fake()->name(),
            'avatar_url' => 'https://avatars.githubusercontent.com/u/'.fake()->numberBetween(1, 999999),
            'company' => fake()->optional(0.6)->company(),
            'is_bot' => false,
            'is_anonymized' => false,
        ];
    }

    public function bot(): static
    {
        return $this->state(fn (): array => [
            'login' => 'dependabot[bot]',
            'is_bot' => true,
            'company' => null,
        ]);
    }
}
