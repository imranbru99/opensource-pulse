<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\AccountLifecycleController;
use App\Http\Controllers\Auth\GitHubAuthController;
use App\Http\Controllers\Public\CompareController;
use App\Http\Controllers\Public\ContentAndGovernanceController;
use App\Http\Controllers\Public\ExploreController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\PublicCollectionController;
use App\Http\Controllers\Public\RepositoryImportController;
use App\Http\Controllers\Public\RepositoryReportController;
use App\Http\Controllers\Public\SitemapController;
use App\Http\Controllers\Public\TaxonomyController;
use App\Http\Controllers\Public\TrendingController;
use App\Http\Controllers\Webhooks\GitHubWebhookController;
use Illuminate\Support\Facades\Route;

// Public SSR pages
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::post('/search/import', [RepositoryImportController::class, 'queue'])->name('search.import');
Route::get('/explore', [ExploreController::class, 'index'])->name('explore');
Route::get('/compare', [CompareController::class, 'index'])->name('compare');
Route::get('/trending', [TrendingController::class, 'index'])->name('trending');
Route::get('/languages/{slug}', [TaxonomyController::class, 'language'])->name('languages.show');
Route::get('/topics/{slug}', [TaxonomyController::class, 'topic'])->name('topics.show');
Route::get('/c/{slug}', [PublicCollectionController::class, 'show'])->name('collections.public');

// Repository report, releases, RSS, CSV, PDF, importing progress
Route::get('/r/{owner}/{repo}', [RepositoryReportController::class, 'show'])->name('repositories.show');
Route::get('/r/{owner}/{repo}/importing', [RepositoryImportController::class, 'progress'])->name('repositories.importing');
Route::get('/r/{owner}/{repo}/releases', [RepositoryReportController::class, 'releases'])->name('repositories.releases');
Route::get('/r/{owner}/{repo}/releases.rss', [RepositoryReportController::class, 'releasesRss'])->name('repositories.releases.rss');
Route::get('/r/{owner}/{repo}/export.csv', [RepositoryReportController::class, 'exportCsv'])->name('repositories.export.csv');
Route::get('/r/{owner}/{repo}/report.pdf', [RepositoryReportController::class, 'exportPdf'])->name('repositories.export.pdf');
Route::post('/r/{owner}/{repo}/resync', [RepositoryReportController::class, 'manualResync'])->middleware('auth')->name('repositories.resync');

// Badges, embeds, OG image
Route::get('/badges/{owner}/{repo}/score.svg', [RepositoryReportController::class, 'scoreBadge'])->name('badges.score');
Route::get('/badges/{owner}/{repo}/release.svg', [RepositoryReportController::class, 'releaseBadge'])->name('badges.release');
Route::get('/embed/{owner}/{repo}', [RepositoryReportController::class, 'embedCard'])->name('embed.card');
Route::get('/og/{owner}/{repo}.png', [RepositoryReportController::class, 'ogImage'])->name('og.image');

// Editorial, Docs, Legal & Governance
Route::get('/how-scoring-works', [ContentAndGovernanceController::class, 'scoring'])->name('scoring');
Route::get('/features', fn () => app(ContentAndGovernanceController::class)->page('features'))->name('pages.features');
Route::get('/pricing', fn () => app(ContentAndGovernanceController::class)->page('pricing'))->name('pages.pricing');
Route::get('/docs', [ContentAndGovernanceController::class, 'docs'])->name('docs');
Route::get('/docs/api', [ContentAndGovernanceController::class, 'apiDocs'])->name('docs.api');
Route::get('/self-hosting', [ContentAndGovernanceController::class, 'selfHosting'])->name('self-hosting');
Route::get('/blog', [ContentAndGovernanceController::class, 'blog'])->name('blog.index');
Route::get('/blog/{slug}', [ContentAndGovernanceController::class, 'blogShow'])->name('blog.show');
Route::get('/changelog', [ContentAndGovernanceController::class, 'changelog'])->name('changelog');
Route::get('/about', fn () => app(ContentAndGovernanceController::class)->page('about'))->name('pages.about');
Route::get('/contact', [ContentAndGovernanceController::class, 'contact'])->name('contact');
Route::post('/contact', [ContentAndGovernanceController::class, 'submitContact'])->name('contact.store');
Route::get('/privacy', fn () => app(ContentAndGovernanceController::class)->page('privacy'))->name('pages.privacy');
Route::get('/terms', fn () => app(ContentAndGovernanceController::class)->page('terms'))->name('pages.terms');
Route::get('/data-removal', [ContentAndGovernanceController::class, 'dataRemoval'])->name('data-removal');
Route::post('/data-removal', [ContentAndGovernanceController::class, 'submitDataRemoval'])->name('data-removal.store');
Route::get('/alerts/unsubscribe/{token}', [ContentAndGovernanceController::class, 'unsubscribeAlert'])->name('alerts.unsubscribe');

// System SEO & Webhooks
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
Route::post('/webhooks/github', [GitHubWebhookController::class, 'handle'])->name('webhooks.github');

// Auth & Account Lifecycle
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [GitHubAuthController::class, 'showLogin'])->name('login');
    Route::get('/auth/github/redirect', [GitHubAuthController::class, 'redirect'])->name('auth.github.redirect');
    Route::get('/auth/github/callback', [GitHubAuthController::class, 'callback'])->name('auth.github.callback');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [GitHubAuthController::class, 'logout'])->name('logout');
    Route::post('/app/account/revoke-token', [AccountLifecycleController::class, 'revokeToken'])->name('account.revoke-token');
    Route::post('/app/account/export', [AccountLifecycleController::class, 'exportData'])->name('account.export');
    Route::delete('/app/account', [AccountLifecycleController::class, 'destroyAccount'])->name('account.destroy');
});
