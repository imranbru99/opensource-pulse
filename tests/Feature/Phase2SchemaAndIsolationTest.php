<?php

declare(strict_types=1);

use App\Domain\Repositories\Enums\Visibility;
use App\Models\Repository;
use App\Models\RepositoryClaim;
use App\Models\ScoringFormula;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Gate;

it('seeds demo data cleanly and idempotently', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class); // Idempotency check

    expect(Repository::query()->count())->toBe(5)
        ->and(ScoringFormula::active()->version)->toBe('v1.0')
        ->and(User::query()->count())->toBe(3);
});

it('isolates private and opted-out repositories via global scope and policies', function (): void {
    $publicRepo = Repository::factory()->create(['visibility' => Visibility::Public]);
    $privateRepo = Repository::factory()->private()->create();
    $optedOutRepo = Repository::factory()->optedOut()->create();

    // Default queries NEVER return private or opted-out repos
    $ids = Repository::query()->pluck('id')->all();
    expect($ids)->toContain($publicRepo->id)
        ->not->toContain($privateRepo->id)
        ->not->toContain($optedOutRepo->id);

    $guest = null;
    $otherUser = User::factory()->create();
    $claimer = User::factory()->maintainer()->create();
    $admin = User::factory()->admin()->create();

    RepositoryClaim::query()->create([
        'repository_id' => $privateRepo->id,
        'user_id' => $claimer->id,
        'permission_level' => 'admin',
        'verified_at' => now(),
        'last_verified_at' => now(),
    ]);

    expect(Gate::forUser($guest)->allows('view', $publicRepo))->toBeTrue()
        ->and(Gate::forUser($guest)->allows('view', $privateRepo))->toBeFalse()
        ->and(Gate::forUser($otherUser)->allows('view', $privateRepo))->toBeFalse()
        ->and(Gate::forUser($claimer)->allows('view', $privateRepo))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('view', $privateRepo))->toBeTrue()
        ->and(Gate::forUser($otherUser)->allows('view', $optedOutRepo))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('view', $optedOutRepo))->toBeTrue();
});
