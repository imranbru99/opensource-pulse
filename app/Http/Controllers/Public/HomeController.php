<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Repository;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $featured = Repository::query()
            ->where('is_featured', true)
            ->with('currentHealthScore')
            ->orderByDesc('stars_count')
            ->limit(6)
            ->get();

        $exampleRepo = $featured->first()
            ?? Repository::query()->with('currentHealthScore')->orderByDesc('stars_count')->first();

        $trending = Repository::query()
            ->with('currentHealthScore')
            ->orderByDesc('stars_count')
            ->limit(4)
            ->get();

        return view('home', [
            'featured' => $featured,
            'exampleRepo' => $exampleRepo,
            'trending' => $trending,
        ]);
    }
}
