<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Reports\Services\RepositoryReportDataService;
use App\Domain\Repositories\Actions\ImportRepositoryAction;
use App\Http\Controllers\Controller;
use App\Models\HealthScore;
use App\Models\Repository;
use App\Models\RepositoryMetric;
use App\Models\ScoringFormula;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RepositoryApiController extends Controller
{
    public function openApi(): JsonResponse
    {
        $spec = [
            'openapi' => '3.1.0',
            'info' => [
                'title' => 'OpenSource Pulse API',
                'version' => '1.0.0',
                'license' => ['name' => 'MIT'],
                'description' => 'Transparent GitHub repository health, releases, metrics, and score history API.',
            ],
            'servers' => [['url' => url('/api/v1')]],
            'components' => [
                'securitySchemes' => [
                    'sanctumBearer' => [
                        'type' => 'http',
                        'scheme' => 'bearer',
                        'bearerFormat' => 'Sanctum Personal Access Token',
                    ],
                ],
            ],
            'paths' => [
                '/repositories' => [
                    'get' => [
                        'summary' => 'List tracked public repositories',
                        'parameters' => [
                            ['name' => 'language', 'in' => 'query', 'schema' => ['type' => 'string']],
                            ['name' => 'topic', 'in' => 'query', 'schema' => ['type' => 'string']],
                            ['name' => 'license', 'in' => 'query', 'schema' => ['type' => 'string']],
                            ['name' => 'per_page', 'in' => 'query', 'schema' => ['type' => 'integer', 'default' => 20]],
                        ],
                        'responses' => ['200' => ['description' => 'Paginated repository list']],
                    ],
                ],
                '/repositories/{owner}/{repo}' => [
                    'get' => [
                        'summary' => 'Get repository summary and current health score',
                        'responses' => [
                            '200' => ['description' => 'Repository detail'],
                            '404' => ['description' => 'Repository not found or private'],
                        ],
                    ],
                ],
                '/repositories/{owner}/{repo}/metrics' => [
                    'get' => [
                        'summary' => 'Get precomputed repository metrics with definitions and sample sizes',
                        'parameters' => [
                            ['name' => 'window', 'in' => 'query', 'schema' => ['type' => 'integer', 'enum' => [30, 90, 180, 365], 'default' => 90]],
                            ['name' => 'exclude_bots', 'in' => 'query', 'schema' => ['type' => 'boolean', 'default' => true]],
                        ],
                        'responses' => ['200' => ['description' => 'Metrics payload']],
                    ],
                ],
                '/repositories/{owner}/{repo}/releases' => [
                    'get' => [
                        'summary' => 'List repository releases and asset download totals',
                        'responses' => ['200' => ['description' => 'Paginated releases']],
                    ],
                ],
                '/repositories/{owner}/{repo}/scores' => [
                    'get' => [
                        'summary' => 'Get historical health scores with formula versions',
                        'responses' => ['200' => ['description' => 'Paginated score history']],
                    ],
                ],
                '/repositories/{owner}/{repo}/sync' => [
                    'post' => [
                        'summary' => 'Queue a repository sync (requires sync:trigger Sanctum ability)',
                        'security' => [['sanctumBearer' => []]],
                        'responses' => [
                            '202' => ['description' => 'Sync queued'],
                            '401' => ['description' => 'Unauthenticated'],
                            '403' => ['description' => 'Missing sync:trigger ability'],
                        ],
                    ],
                ],
            ],
        ];

        return $this->json($spec);
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min(50, max(1, $request->integer('per_page', 20)));
        $query = Repository::query()->with('currentHealthScore');

        if ($request->filled('language')) {
            $query->whereRaw('LOWER(language) = ?', [strtolower((string) $request->string('language'))]);
        }
        if ($request->filled('license')) {
            $query->where('license_spdx', (string) $request->string('license'));
        }
        if ($request->filled('topic')) {
            $query->whereJsonContains('topics', strtolower((string) $request->string('topic')));
        }

        $page = $query->orderByDesc('stars_count')->paginate($perPage);

        return $this->json([
            'data' => $page->getCollection()->map(fn (Repository $r): array => $this->serializeRepo($r))->values()->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ]);
    }

    public function show(Request $request, string $owner, string $repo): JsonResponse
    {
        $repository = $this->resolveAuthorizedRepo($owner, $repo, $request->user('sanctum'));

        return $this->json(['data' => $this->serializeRepo($repository)]);
    }

    public function metrics(Request $request, string $owner, string $repo): JsonResponse
    {
        $repository = $this->resolveAuthorizedRepo($owner, $repo, $request->user('sanctum'));
        $window = in_array($request->integer('window', 90), [30, 90, 180, 365], true) ? $request->integer('window', 90) : 90;
        $excludeBots = $request->boolean('exclude_bots', true);

        $defs = RepositoryReportDataService::metricDefinitions();
        $rows = RepositoryMetric::query()
            ->where('repository_id', $repository->id)
            ->where('window_days', $window)
            ->where('exclude_bots', $excludeBots)
            ->orderBy('metric_key')
            ->get();

        return $this->json([
            'repository' => $repository->full_name,
            'window_days' => $window,
            'exclude_bots' => $excludeBots,
            'last_synced_at' => $repository->last_synced_at?->toIso8601String(),
            'data' => $rows->map(fn (RepositoryMetric $m): array => [
                'key' => $m->metric_key,
                'label' => $defs[$m->metric_key]['label'] ?? $m->metric_key,
                'definition' => $defs[$m->metric_key]['definition'] ?? null,
                'value' => $m->value,
                'value_p75' => $m->value_p75,
                'sample_size' => $m->sample_size,
                'computed_at' => $m->computed_at->toIso8601String(),
            ])->values()->all(),
        ]);
    }

    public function releases(Request $request, string $owner, string $repo): JsonResponse
    {
        $repository = $this->resolveAuthorizedRepo($owner, $repo, $request->user('sanctum'));
        $page = $repository->releases()
            ->where('is_draft', false)
            ->with('assets')
            ->orderByDesc('published_at')
            ->paginate(20);

        return $this->json([
            'repository' => $repository->full_name,
            'data' => $page->getCollection()->map(fn ($rel): array => [
                'tag_name' => $rel->tag_name,
                'name' => $rel->name,
                'source_type' => $rel->source_type,
                'is_semver' => $rel->is_semver,
                'is_prerelease' => $rel->is_prerelease,
                'published_at' => $rel->published_at?->toIso8601String(),
                'total_downloads' => $rel->total_downloads,
                'assets_count' => $rel->assets->count(),
            ])->values()->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ]);
    }

    public function scores(Request $request, string $owner, string $repo): JsonResponse
    {
        $repository = $this->resolveAuthorizedRepo($owner, $repo, $request->user('sanctum'));
        $page = HealthScore::query()
            ->where('repository_id', $repository->id)
            ->where('exclude_bots', true)
            ->orderByDesc('computed_at')
            ->paginate(20);

        return $this->json([
            'repository' => $repository->full_name,
            'data' => $page->getCollection()->map(fn (HealthScore $s): array => [
                'formula_version' => $s->formula_version,
                'status' => $s->status->value,
                'maintenance_mode' => $s->maintenance_mode,
                'overall_score' => $s->overall_score,
                'data_coverage_pct' => $s->data_coverage_pct,
                'categories' => [
                    'activity' => $s->activity_score,
                    'responsiveness' => $s->responsiveness_score,
                    'contributor_resilience' => $s->contributor_resilience_score,
                    'release_reliability' => $s->release_reliability_score,
                    'hygiene' => $s->hygiene_score,
                ],
                'computed_at' => $s->computed_at->toIso8601String(),
            ])->values()->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
            ],
        ]);
    }

    public function triggerSync(Request $request, string $owner, string $repo, ImportRepositoryAction $importer): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('sanctum');
        if (! $user->tokenCan('sync:trigger')) {
            return $this->json(['message' => 'Token lacks required sync:trigger ability.'], 403);
        }

        $repository = $this->resolveAuthorizedRepo($owner, $repo, $user);
        $result = $importer->execute($repository->full_name, $user, $repository->isPrivate());

        return $this->json([
            'status' => 'queued',
            'repository' => $repository->full_name,
            'sync_run_id' => $result['sync_run']->id,
        ], 202);
    }

    private function resolveAuthorizedRepo(string $owner, string $repo, ?User $user): Repository
    {
        $repository = Repository::withPrivateAndOptedOut()
            ->whereRaw('LOWER(full_name) = ?', [strtolower("{$owner}/{$repo}")])
            ->with('currentHealthScore')
            ->firstOrFail();

        if (! Gate::forUser($user)->allows('view', $repository)) {
            abort(404);
        }

        return $repository;
    }

    /** @return array<string, mixed> */
    private function serializeRepo(Repository $r): array
    {
        $score = $r->currentHealthScore;

        return [
            'github_id' => $r->github_id,
            'full_name' => $r->full_name,
            'description' => $r->description,
            'language' => $r->language,
            'license_spdx' => $r->license_spdx,
            'topics' => $r->topics ?? [],
            'stars_count' => $r->stars_count,
            'forks_count' => $r->forks_count,
            'is_archived' => $r->is_archived,
            'visibility' => $r->visibility->value,
            'last_synced_at' => $r->last_synced_at?->toIso8601String(),
            'health_score' => $score ? [
                'formula_version' => $score->formula_version,
                'status' => $score->status->value,
                'maintenance_mode' => $score->maintenance_mode,
                'overall_score' => $score->overall_score,
                'data_coverage_pct' => $score->data_coverage_pct,
            ] : null,
        ];
    }

    /** @param array<string, mixed> $data */
    private function json(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status, [
            'X-Pulse-Formula-Version' => ScoringFormula::active()->version,
        ]);
    }
}
