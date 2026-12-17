<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Repository;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExploreController extends Controller
{
    public function index(Request $request): View
    {
        $language = trim((string) $request->string('language', ''));
        $topic = trim((string) $request->string('topic', ''));
        $license = trim((string) $request->string('license', ''));
        $search = trim((string) $request->string('q', ''));
        $minScore = $request->filled('min_score') ? (float) $request->input('min_score') : null;
        $sort = (string) $request->string('sort', 'score');

        $query = Repository::query()
            ->leftJoin('health_scores as hs', function ($join): void {
                $join->on('hs.repository_id', '=', 'repositories.id')
                    ->where('hs.is_current', true)
                    ->where('hs.window_days', 90)
                    ->where('hs.exclude_bots', true);
            })
            ->select(['repositories.*', 'hs.overall_score as current_overall_score', 'hs.status as current_health_status', 'hs.maintenance_mode as current_maintenance_mode'])
            ->with('currentHealthScore');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('repositories.full_name', 'like', "%{$search}%")
                    ->orWhere('repositories.description', 'like', "%{$search}%");
            });
        }

        if ($language !== '') {
            $query->whereRaw('LOWER(repositories.language) = ?', [strtolower($language)]);
        }

        if ($license !== '') {
            $query->where('repositories.license_spdx', $license);
        }

        if ($topic !== '') {
            $query->whereJsonContains('repositories.topics', strtolower($topic));
        }

        if ($minScore !== null) {
            $query->whereRaw('hs.overall_score >= ?', [$minScore]);
        }

        match ($sort) {
            'stars' => $query->orderByDesc('repositories.stars_count'),
            'recent' => $query->orderByDesc('repositories.github_pushed_at'),
            default => $query->orderByRaw('CASE WHEN hs.overall_score IS NULL THEN 1 ELSE 0 END ASC')
                ->orderByDesc('hs.overall_score')
                ->orderByDesc('repositories.stars_count'),
        };

        $repositories = $query->paginate(18)->withQueryString();

        $languages = Repository::query()->whereNotNull('language')->distinct()->orderBy('language')->pluck('language');
        $licenses = Repository::query()->whereNotNull('license_spdx')->distinct()->orderBy('license_spdx')->pluck('license_spdx');

        return view('explore.index', [
            'repositories' => $repositories,
            'languages' => $languages,
            'licenses' => $licenses,
            'filters' => compact('language', 'topic', 'license', 'search', 'minScore', 'sort'),
        ]);
    }
}
