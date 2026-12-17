<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Repository;
use Illuminate\View\View;

class TaxonomyController extends Controller
{
    public function language(string $slug): View
    {
        $normalized = strtolower(str_replace('-', ' ', $slug));
        $repositories = Repository::query()
            ->whereRaw('LOWER(language) = ?', [$normalized])
            ->with('currentHealthScore')
            ->orderByDesc('stars_count')
            ->paginate(20);

        $minForIndex = (int) config('pulse.seo.min_repos_for_taxonomy_index', 5);

        return view('taxonomy.show', [
            'kind' => 'Language',
            'label' => ucfirst($slug),
            'slug' => $slug,
            'repositories' => $repositories,
            'noindex' => $repositories->total() < $minForIndex,
        ]);
    }

    public function topic(string $slug): View
    {
        $normalized = strtolower($slug);
        $repositories = Repository::query()
            ->whereJsonContains('topics', $normalized)
            ->with('currentHealthScore')
            ->orderByDesc('stars_count')
            ->paginate(20);

        $minForIndex = (int) config('pulse.seo.min_repos_for_taxonomy_index', 5);

        return view('taxonomy.show', [
            'kind' => 'Topic',
            'label' => "#{$normalized}",
            'slug' => $slug,
            'repositories' => $repositories,
            'noindex' => $repositories->total() < $minForIndex,
        ]);
    }
}
