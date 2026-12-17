<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use Illuminate\View\View;

class PublicCollectionController extends Controller
{
    public function show(string $slug): View
    {
        $collection = Collection::query()
            ->where('slug', $slug)
            ->where('is_public', true)
            ->with(['user', 'repositories.currentHealthScore'])
            ->firstOrFail();

        return view('collections.show', [
            'collection' => $collection,
        ]);
    }
}
