<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\GitHubAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<GitHubAccount>
 */
class GitHubAccountFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'github_user_id' => fake()->unique()->numberBetween(1000, 99999999),
            'login' => fake()->unique()->userName(),
            'avatar_url' => 'https://avatars.githubusercontent.com/u/'.fake()->numberBetween(1, 999999),
            'access_token' => 'gho_'.Str::random(36),
            'refresh_token' => null,
            'token_expires_at' => null,
            'scopes' => ['read:user', 'user:email'],
            'revoked_at' => null,
        ];
    }
}
