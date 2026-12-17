<?php

declare(strict_types=1);

use App\Domain\GitHub\Enums\SyncStatus;
use App\Domain\Repositories\Actions\ImportRepositoryAction;
use App\Domain\Repositories\Actions\RevokePrivateAccessAction;
use App\Domain\Repositories\Services\RepositoryIdentifierParser;
use App\Jobs\Sync\OrchestrateRepositorySyncJob;
use App\Models\Commit;
use App\Models\Issue;
use App\Models\PullRequest;
use App\Models\Release;
use App\Models\Repository;
use App\Models\ServerToken;
use App\Models\SyncCursor;
use App\Models\SyncRun;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('parses owner/repo and GitHub URLs strictly', function (): void {
    $parser = new RepositoryIdentifierParser;

    expect($parser->parse('laravel/framework'))->toBe([
        'owner' => 'laravel',
        'name' => 'framework',
        'full_name' => 'laravel/framework',
    ])->and($parser->parse('https://github.com/laravel/framework.git'))->toBe([
        'owner' => 'laravel',
        'name' => 'framework',
        'full_name' => 'laravel/framework',
    ]);

    expect(fn () => $parser->parse('not-a-repo'))->toThrow(InvalidArgumentException::class);
});

it('imports a repository, pauses on rate limit mid-commit-backfill, and resumes cleanly from saved cursor', function (): void {
    ServerToken::query()->create([
        'label' => 'Pool Primary',
        'token' => 'ghp_pool_sync_test',
        'is_active' => true,
        'rest_remaining' => 5000,
        'graphql_remaining' => 5000,
    ]);

    $commitPageCalls = 0;

    Http::fake(function (Request $req) use (&$commitPageCalls) {
        if (str_contains($req->url(), '/graphql')) {
            $query = (string) ($req['query'] ?? '');
            $vars = (array) ($req['variables'] ?? []);

            if (str_contains($query, 'query RepoMetadata')) {
                return Http::response([
                    'data' => [
                        'repository' => [
                            'databaseId' => 1234567,
                            'name' => 'demo-lib',
                            'nameWithOwner' => 'acme/demo-lib',
                            'owner' => ['login' => 'acme'],
                            'description' => 'A well-tested library',
                            'primaryLanguage' => ['name' => 'PHP'],
                            'licenseInfo' => ['spdxId' => 'MIT', 'name' => 'MIT License'],
                            'repositoryTopics' => ['nodes' => [['topic' => ['name' => 'php']]]],
                            'stargazerCount' => 420,
                            'forkCount' => 35,
                            'watchers' => ['totalCount' => 20],
                            'issues' => ['totalCount' => 3],
                            'pullRequests' => ['totalCount' => 1],
                            'defaultBranchRef' => ['name' => 'main'],
                            'isArchived' => false,
                            'isFork' => false,
                            'isPrivate' => false,
                            'createdAt' => now()->subYears(2)->toIso8601String(),
                            'pushedAt' => now()->subDay()->toIso8601String(),
                            'readmeRoot' => ['oid' => 'abc'],
                            'securityRoot' => ['oid' => 'def'],
                        ],
                        'rateLimit' => ['limit' => 5000, 'cost' => 1, 'remaining' => 4950, 'resetAt' => now()->addHour()->toIso8601String()],
                    ],
                ], 200);
            }

            if (str_contains($query, 'query RepoCommits')) {
                $commitPageCalls++;
                // Page 1 succeeds and returns cursor_page_1
                if ($commitPageCalls === 1) {
                    return Http::response([
                        'data' => [
                            'repository' => [
                                'defaultBranchRef' => [
                                    'target' => [
                                        'history' => [
                                            'pageInfo' => ['hasNextPage' => true, 'endCursor' => 'cursor_page_1'],
                                            'nodes' => [
                                                [
                                                    'oid' => str_repeat('a', 40),
                                                    'committedDate' => now()->subDays(2)->toIso8601String(),
                                                    'additions' => 50,
                                                    'deletions' => 10,
                                                    'parents' => ['totalCount' => 1],
                                                    'author' => ['user' => ['__typename' => 'User', 'databaseId' => 11, 'login' => 'alice']],
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                            'rateLimit' => ['limit' => 5000, 'cost' => 1, 'remaining' => 4940, 'resetAt' => now()->addHour()->toIso8601String()],
                        ],
                    ], 200);
                }

                // Second call simulates rate-limit interruption right before page 2!
                if ($commitPageCalls === 2) {
                    return Http::response(['message' => 'API rate limit exceeded'], 429, ['Retry-After' => '30']);
                }

                // Third call (resumed!) MUST pass after=cursor_page_1
                expect($vars['after'] ?? null)->toBe('cursor_page_1');

                return Http::response([
                    'data' => [
                        'repository' => [
                            'defaultBranchRef' => [
                                'target' => [
                                    'history' => [
                                        'pageInfo' => ['hasNextPage' => false, 'endCursor' => null],
                                        'nodes' => [
                                            [
                                                'oid' => str_repeat('b', 40),
                                                'committedDate' => now()->subDays(5)->toIso8601String(),
                                                'additions' => 25,
                                                'deletions' => 5,
                                                'parents' => ['totalCount' => 1],
                                                'author' => ['user' => ['__typename' => 'User', 'databaseId' => 12, 'login' => 'bob']],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'rateLimit' => ['limit' => 5000, 'cost' => 1, 'remaining' => 4930, 'resetAt' => now()->addHour()->toIso8601String()],
                    ],
                ], 200);
            }

            if (str_contains($query, 'query RepoReleases')) {
                return Http::response([
                    'data' => [
                        'repository' => [
                            'releases' => [
                                'nodes' => [
                                    [
                                        'databaseId' => 555,
                                        'tagName' => 'v1.2.0',
                                        'name' => 'v1.2.0',
                                        'isPrerelease' => false,
                                        'isDraft' => false,
                                        'publishedAt' => now()->subDays(7)->toIso8601String(),
                                        'description' => "## Changes\n<script>alert(1)</script>Safe text",
                                        'releaseAssets' => ['nodes' => [
                                            ['databaseId' => 701, 'name' => 'app.tar.gz', 'contentType' => 'application/gzip', 'size' => 1024, 'downloadCount' => 300],
                                        ]],
                                    ],
                                ],
                            ],
                        ],
                        'rateLimit' => ['limit' => 5000, 'cost' => 1, 'remaining' => 4920, 'resetAt' => now()->addHour()->toIso8601String()],
                    ],
                ], 200);
            }

            if (str_contains($query, 'query RepoIssues')) {
                return Http::response([
                    'data' => [
                        'repository' => [
                            'issues' => [
                                'pageInfo' => ['hasNextPage' => false, 'endCursor' => null],
                                'nodes' => [[
                                    'databaseId' => 801,
                                    'number' => 1,
                                    'state' => 'CLOSED',
                                    'createdAt' => now()->subDays(10)->toIso8601String(),
                                    'closedAt' => now()->subDays(9)->toIso8601String(),
                                    'updatedAt' => now()->subDays(9)->toIso8601String(),
                                    'author' => ['__typename' => 'User', 'databaseId' => 11, 'login' => 'alice'],
                                    'comments' => ['nodes' => [[
                                        'databaseId' => 901,
                                        'createdAt' => now()->subDays(10)->addHours(4)->toIso8601String(),
                                        'author' => ['__typename' => 'User', 'databaseId' => 12, 'login' => 'bob'],
                                    ]]],
                                ]],
                            ],
                        ],
                        'rateLimit' => ['limit' => 5000, 'cost' => 1, 'remaining' => 4910, 'resetAt' => now()->addHour()->toIso8601String()],
                    ],
                ], 200);
            }

            if (str_contains($query, 'query RepoPullRequests')) {
                return Http::response([
                    'data' => [
                        'repository' => [
                            'pullRequests' => [
                                'pageInfo' => ['hasNextPage' => false, 'endCursor' => null],
                                'nodes' => [[
                                    'databaseId' => 802,
                                    'number' => 2,
                                    'state' => 'MERGED',
                                    'isDraft' => false,
                                    'additions' => 40,
                                    'deletions' => 10,
                                    'changedFiles' => 2,
                                    'createdAt' => now()->subDays(8)->toIso8601String(),
                                    'closedAt' => now()->subDays(7)->toIso8601String(),
                                    'mergedAt' => now()->subDays(7)->toIso8601String(),
                                    'updatedAt' => now()->subDays(7)->toIso8601String(),
                                    'author' => ['__typename' => 'User', 'databaseId' => 11, 'login' => 'alice'],
                                    'reviews' => ['nodes' => [[
                                        'databaseId' => 951,
                                        'state' => 'APPROVED',
                                        'submittedAt' => now()->subDays(8)->addHours(6)->toIso8601String(),
                                        'author' => ['__typename' => 'User', 'databaseId' => 12, 'login' => 'bob'],
                                    ]]],
                                    'comments' => ['nodes' => []],
                                ]],
                            ],
                        ],
                        'rateLimit' => ['limit' => 5000, 'cost' => 1, 'remaining' => 4900, 'resetAt' => now()->addHour()->toIso8601String()],
                    ],
                ], 200);
            }
        }

        if (str_contains($req->url(), '/community/profile')) {
            return Http::response(['files' => ['readme' => ['name' => 'README.md'], 'contributing' => ['name' => 'CONTRIBUTING.md']]], 200, ['ETag' => '"cp1"']);
        }

        if (str_contains($req->url(), '/actions/workflows')) {
            return Http::response(['total_count' => 2], 200, ['ETag' => '"wf1"']);
        }

        return Http::response([], 200);
    });

    // Run 1: hits rate limit on commit page 2 -> pauses with cursor_page_1 saved!
    $import = app(ImportRepositoryAction::class)->execute('acme/demo-lib');
    /** @var Repository $repo */
    $repo = $import['repository']->fresh();
    /** @var SyncRun $run */
    $run = $import['sync_run']->fresh();

    expect($run->status)->toBe(SyncStatus::PausedRateLimit)
        ->and(Commit::query()->where('repository_id', $repo->id)->count())->toBe(1)
        ->and(SyncCursor::query()->where('repository_id', $repo->id)->where('resource_type', 'commits')->value('cursor'))->toBe('cursor_page_1');

    // Clear cooldown cache to simulate Retry-After window expiring, then resume job!
    cache()->flush();
    OrchestrateRepositorySyncJob::dispatchSync($repo->id, $run->id);

    $run->refresh();
    $repo->refresh();

    expect($run->status)->toBe(SyncStatus::Completed)
        ->and($repo->github_id)->toBe(1234567)
        ->and(Commit::query()->where('repository_id', $repo->id)->count())->toBe(2)
        ->and(Release::query()->where('repository_id', $repo->id)->count())->toBe(1)
        ->and(Release::query()->where('repository_id', $repo->id)->value('body_html_sanitized'))->not->toContain('<script>')
        ->and(Issue::query()->where('repository_id', $repo->id)->count())->toBe(1)
        ->and(PullRequest::query()->where('repository_id', $repo->id)->count())->toBe(1)
        ->and(SyncCursor::query()->where('repository_id', $repo->id)->where('resource_type', 'commits')->value('cursor'))->toBeNull();
});

it('purges private repository data completely when access is revoked', function (): void {
    $repo = Repository::factory()->private()->create();
    Commit::query()->create([
        'repository_id' => $repo->id,
        'sha' => str_repeat('c', 40),
        'committed_at' => now()->subDay(),
    ]);
    Release::factory()->for($repo)->create();

    app(RevokePrivateAccessAction::class)->execute($repo, 'installation_removed');

    expect(Commit::query()->where('repository_id', $repo->id)->count())->toBe(0)
        ->and(Release::query()->where('repository_id', $repo->id)->count())->toBe(0);
});
