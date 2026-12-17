<?php

declare(strict_types=1);

use App\Jobs\Sync\OrchestrateRepositorySyncJob;
use App\Models\RemovalRequest;
use App\Models\Repository;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Queue;

it('serves every Section 10 public URL cleanly with SEO metadata and proper indexing', function (): void {
    $this->seed(DatabaseSeeder::class);

    $urls = [
        '/',
        '/explore',
        '/r/pulse-org/beacon-framework',
        '/r/pulse-org/beacon-framework/releases',
        '/r/pulse-org/beacon-framework/releases.rss',
        '/r/pulse-org/beacon-framework/export.csv',
        '/r/pulse-org/beacon-framework/report.pdf',
        '/compare',
        '/compare?repos=pulse-org/beacon-framework,pulse-org/tiny-crypto-stable&window=90',
        '/trending',
        '/languages/php',
        '/topics/php',
        '/c/production-ready-oss',
        '/how-scoring-works',
        '/features',
        '/pricing',
        '/docs',
        '/docs/api',
        '/self-hosting',
        '/blog',
        '/blog/why-medians-beat-averages-in-oss-analytics',
        '/changelog',
        '/about',
        '/contact',
        '/privacy',
        '/terms',
        '/data-removal',
        '/badges/pulse-org/beacon-framework/score.svg',
        '/badges/pulse-org/beacon-framework/release.svg',
        '/embed/pulse-org/beacon-framework',
        '/og/pulse-org/beacon-framework.png',
        '/sitemap.xml',
        '/robots.txt',
    ];

    foreach ($urls as $url) {
        $this->get($url)->assertOk();
    }

    // Thin taxonomy page (<5 repos) MUST emit noindex
    $this->get('/languages/php')->assertSee('content="noindex, follow"', false);

    // SVG badges & embed CSP
    $this->get('/badges/pulse-org/beacon-framework/score.svg')
        ->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8')
        ->assertSee('91/100');

    $this->get('/embed/pulse-org/beacon-framework')
        ->assertHeaderMissing('X-Frame-Options')
        ->assertSee('pulse-org/beacon-framework');
});

it('never leaks private repositories in public pages, sitemap, badges, or comparisons', function (): void {
    $this->seed(DatabaseSeeder::class);
    $privateRepo = Repository::factory()->private()->create([
        'owner' => 'secret-org',
        'name' => 'internal-core',
        'full_name' => 'secret-org/internal-core',
    ]);

    $this->get('/r/secret-org/internal-core')->assertNotFound();
    $this->get('/badges/secret-org/internal-core/score.svg')->assertNotFound();
    $this->get('/sitemap.xml')->assertOk()->assertDontSee('secret-org/internal-core');
    $this->get('/compare?repos=secret-org/internal-core')->assertOk()->assertDontSee('secret-org/internal-core');
    $this->get('/explore?q=internal-core')->assertOk()->assertDontSee('secret-org/internal-core');

    // Renamed repository redirects with 301
    $repo = Repository::query()->where('full_name', 'pulse-org/beacon-framework')->firstOrFail();
    $repo->update(['previous_full_names' => ['old-org/beacon-legacy']]);
    $this->get('/r/old-org/beacon-legacy')->assertRedirect('/r/pulse-org/beacon-framework')->assertStatus(301);
});

it('queues an untracked public repository from search and shows progress page without hitting GitHub synchronously', function (): void {
    Queue::fake();

    $response = $this->post('/search/import', ['repository' => 'https://github.com/new-org/new-tool']);
    $response->assertRedirect('/r/new-org/new-tool/importing');

    Queue::assertPushed(OrchestrateRepositorySyncJob::class);

    $this->get('/r/new-org/new-tool/importing')
        ->assertOk()
        ->assertSee('new-org/new-tool');
});

it('accepts data removal opt-out requests and shows private insights only to verified maintainers', function (): void {
    $this->seed(DatabaseSeeder::class);

    $this->post('/data-removal', [
        'request_type' => 'contributor_anonymize',
        'target_identifier' => 'octocat',
        'requester_name' => 'Octo Cat',
        'requester_email' => 'octo@example.com',
        'reason' => 'Privacy request',
    ])->assertRedirect();

    expect(RemovalRequest::query()->where('target_identifier', 'octocat')->exists())->toBeTrue();

    // Guest must NOT see maintainer private insights
    $this->get('/r/pulse-org/beacon-framework?tab=contributors')
        ->assertOk()
        ->assertDontSee('Maintainer Private Insights');

    // Verified maintainer DOES see maintainer private insights
    $maintainer = User::query()->where('email', 'maintainer@opensourcepulse.local')->firstOrFail();
    $this->actingAs($maintainer)
        ->get('/r/pulse-org/beacon-framework?tab=contributors')
        ->assertOk()
        ->assertSee('Maintainer Private Insights');
});
