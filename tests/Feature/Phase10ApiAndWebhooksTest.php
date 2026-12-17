<?php

declare(strict_types=1);

use App\Jobs\Sync\OrchestrateRepositorySyncJob;
use App\Models\Commit;
use App\Models\GitHubInstallation;
use App\Models\Repository;
use App\Models\RepositoryClaim;
use App\Models\User;
use App\Models\WebhookDelivery;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Queue;

it('serves OpenAPI 3.1 schema and matching /api/v1 endpoints with Sanctum auth and private isolation', function (): void {
    $this->seed(DatabaseSeeder::class);

    $this->getJson('/api/v1/openapi.json')
        ->assertOk()
        ->assertJsonPath('openapi', '3.1.0')
        ->assertJsonStructure(['paths' => ['/repositories', '/repositories/{owner}/{repo}', '/repositories/{owner}/{repo}/metrics', '/repositories/{owner}/{repo}/releases', '/repositories/{owner}/{repo}/scores', '/repositories/{owner}/{repo}/sync']]);

    $this->getJson('/api/v1/repositories')
        ->assertOk()
        ->assertHeader('X-Pulse-Formula-Version')
        ->assertJsonPath('meta.total', 5);

    $this->getJson('/api/v1/repositories/pulse-org/beacon-framework')
        ->assertOk()
        ->assertJsonPath('data.full_name', 'pulse-org/beacon-framework')
        ->assertJsonPath('data.health_score.formula_version', 'v1.0');

    $this->getJson('/api/v1/repositories/pulse-org/beacon-framework/metrics?window=90')
        ->assertOk()
        ->assertJsonPath('window_days', 90);

    $this->getJson('/api/v1/repositories/pulse-org/beacon-framework/releases')->assertOk();
    $this->getJson('/api/v1/repositories/pulse-org/beacon-framework/scores')->assertOk();

    // Private repo isolation on API
    $privateRepo = Repository::factory()->private()->create(['owner' => 'priv', 'name' => 'vault', 'full_name' => 'priv/vault']);
    $this->getJson('/api/v1/repositories/priv/vault')->assertNotFound();

    $maintainer = User::factory()->maintainer()->create();
    RepositoryClaim::query()->create([
        'repository_id' => $privateRepo->id,
        'user_id' => $maintainer->id,
        'permission_level' => 'admin',
        'verified_at' => now(),
        'last_verified_at' => now(),
    ]);

    $readToken = $maintainer->createToken('read-only', ['read'])->plainTextToken;
    $syncToken = $maintainer->createToken('sync-bot', ['read', 'sync:trigger'])->plainTextToken;

    // POST /sync requires auth + sync:trigger ability
    Queue::fake();
    $this->postJson('/api/v1/repositories/pulse-org/beacon-framework/sync')->assertUnauthorized();

    $this->withToken($readToken)->getJson('/api/v1/repositories/priv/vault')->assertOk();
    $this->withToken($readToken)->postJson('/api/v1/repositories/pulse-org/beacon-framework/sync')->assertForbidden();
    app('auth')->forgetGuards();
    $this->withToken($syncToken)->postJson('/api/v1/repositories/pulse-org/beacon-framework/sync')->assertAccepted();
    Queue::assertPushed(OrchestrateRepositorySyncJob::class);
});

it('verifies GitHub webhook HMAC signature, deduplicates delivery IDs, and purges private repos on uninstall', function (): void {
    config()->set('pulse.github.webhook_secret', 'test_wh_secret');

    $inst = GitHubInstallation::query()->create([
        'installation_id' => 777001,
        'account_github_id' => 123,
        'account_login' => 'priv-org',
        'account_type' => 'Organization',
    ]);

    $privateRepo = Repository::factory()->private()->create([
        'github_installation_id' => $inst->id,
    ]);
    Commit::query()->create([
        'repository_id' => $privateRepo->id,
        'sha' => str_repeat('f', 40),
        'committed_at' => now()->subDay(),
    ]);

    $payload = json_encode([
        'action' => 'deleted',
        'installation' => ['id' => 777001],
    ], JSON_THROW_ON_ERROR);

    // Invalid signature rejected with 401
    $this->call('POST', '/webhooks/github', [], [], [], [
        'HTTP_X_HUB_SIGNATURE_256' => 'sha256=invalid',
        'HTTP_X_GITHUB_DELIVERY' => 'deliv-1',
        'HTTP_X_GITHUB_EVENT' => 'installation',
        'CONTENT_TYPE' => 'application/json',
    ], $payload)->assertUnauthorized();

    $validSig = 'sha256='.hash_hmac('sha256', $payload, 'test_wh_secret');

    // Valid delivery accepted & processed -> purges private repo commits
    $this->call('POST', '/webhooks/github', [], [], [], [
        'HTTP_X_HUB_SIGNATURE_256' => $validSig,
        'HTTP_X_GITHUB_DELIVERY' => 'deliv-1',
        'HTTP_X_GITHUB_EVENT' => 'installation',
        'CONTENT_TYPE' => 'application/json',
    ], $payload)->assertAccepted();

    expect(WebhookDelivery::query()->where('delivery_id', 'deliv-1')->value('status'))->toBe('processed')
        ->and($inst->fresh()?->uninstalled_at)->not->toBeNull()
        ->and(Commit::query()->where('repository_id', $privateRepo->id)->count())->toBe(0);

    // Duplicate delivery ID ignored idempotently
    $this->call('POST', '/webhooks/github', [], [], [], [
        'HTTP_X_HUB_SIGNATURE_256' => $validSig,
        'HTTP_X_GITHUB_DELIVERY' => 'deliv-1',
        'HTTP_X_GITHUB_EVENT' => 'installation',
        'CONTENT_TYPE' => 'application/json',
    ], $payload)->assertOk()->assertJsonPath('status', 'duplicate_ignored');
});
