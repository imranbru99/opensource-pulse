<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Domain\Reports\Services\RepositoryReportDataService;
use App\Http\Controllers\Controller;
use App\Models\Repository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CompareController extends Controller
{
    public function __construct(
        private readonly RepositoryReportDataService $reportData,
    ) {}

    public function index(Request $request): View
    {
        $window = in_array($request->integer('window', 90), [30, 90, 180, 365], true) ? $request->integer('window', 90) : 90;
        $excludeBots = ! $request->boolean('include_bots');

        $rawRepos = (string) $request->string('repos', '');
        $names = array_values(array_unique(array_filter(array_map(
            static fn (string $s): string => strtolower(trim($s)),
            explode(',', $rawRepos)
        ))));

        $names = array_slice($names, 0, 4);

        // PublicRepositoryScope automatically prevents private/opted-out repos from appearing in comparisons
        $repositories = $names !== []
            ? Repository::query()
                ->whereIn(DB::raw('LOWER(full_name)'), $names)
                ->with('currentHealthScore')
                ->get()
            : Repository::query()->with('currentHealthScore')->orderByDesc('stars_count')->limit(3)->get();

        $compared = [];
        foreach ($repositories as $repo) {
            $compared[] = [
                'repository' => $repo,
                'report' => $this->reportData->getReportData($repo, $window, $excludeBots),
            ];
        }

        $availableRepos = Repository::query()->orderByDesc('stars_count')->limit(40)->pluck('full_name');

        return view('compare.index', [
            'compared' => $compared,
            'window' => $window,
            'excludeBots' => $excludeBots,
            'availableRepos' => $availableRepos,
            'hasCustomQuery' => $rawRepos !== '',
        ]);
    }
}
