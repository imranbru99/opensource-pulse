<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Repository;
use App\Models\RepositorySnapshot;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class TrendingController extends Controller
{
    public function index(): View
    {
        $movers = Cache::remember('public:trending:weekly', 900, function (): array {
            $repos = Repository::query()->with('currentHealthScore')->get();
            $weekAgo = now()->subDays(7)->startOfDay();

            $rows = [];
            foreach ($repos as $repo) {
                $latest = RepositorySnapshot::query()->where('repository_id', $repo->id)->orderByDesc('snapshot_date')->first();
                $prior = RepositorySnapshot::query()->where('repository_id', $repo->id)->where('snapshot_date', '<=', $weekAgo)->orderByDesc('snapshot_date')->first()
                    ?? RepositorySnapshot::query()->where('repository_id', $repo->id)->orderBy('snapshot_date')->first();

                $starDelta = ($latest !== null && $prior !== null) ? ($latest->stars_count - $prior->stars_count) : 0;
                $scoreDelta = ($latest?->health_score !== null && $prior?->health_score !== null)
                    ? round($latest->health_score - $prior->health_score, 2)
                    : null;

                $rows[] = [
                    'repository' => $repo,
                    'star_delta' => $starDelta,
                    'score_delta' => $scoreDelta,
                ];
            }

            usort($rows, static fn (array $a, array $b): int => $b['star_delta'] <=> $a['star_delta']);

            return array_slice($rows, 0, 25);
        });

        return view('trending.index', ['movers' => $movers]);
    }
}
