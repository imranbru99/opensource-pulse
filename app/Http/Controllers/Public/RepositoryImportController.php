<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Domain\Repositories\Actions\ImportRepositoryAction;
use App\Domain\Repositories\Services\RepositoryIdentifierParser;
use App\Http\Controllers\Controller;
use App\Models\Repository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;

class RepositoryImportController extends Controller
{
    public function __construct(
        private readonly RepositoryIdentifierParser $parser,
        private readonly ImportRepositoryAction $importer,
    ) {}

    public function queue(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'repository' => ['required', 'string', 'max:255'],
        ]);

        try {
            $parsed = $this->parser->parse((string) $validated['repository']);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['repository' => $e->getMessage()])->withInput();
        }

        // If already tracked and synced publicly, jump straight to report!
        $existing = Repository::query()
            ->whereRaw('LOWER(full_name) = ?', [strtolower($parsed['full_name'])])
            ->first();

        if ($existing !== null && $existing->last_synced_at !== null) {
            return redirect()->route('repositories.show', ['owner' => $existing->owner, 'repo' => $existing->name]);
        }

        // Rate-limit new public imports against queue flooding
        $user = $request->user();
        $limitKey = 'import:'.($user !== null ? $user->id : $request->ip());
        $maxAttempts = $request->user() !== null ? 30 : 10;
        if (RateLimiter::tooManyAttempts($limitKey, $maxAttempts)) {
            return back()->withErrors(['repository' => __('Too many import requests. Please wait a minute before trying again.')])->withInput();
        }
        RateLimiter::hit($limitKey, 60);

        try {
            $result = $this->importer->execute($parsed['full_name'], $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['repository' => $e->getMessage()])->withInput();
        }

        return redirect()->route('repositories.importing', [
            'owner' => $result['repository']->owner,
            'repo' => $result['repository']->name,
        ]);
    }

    public function progress(Request $request, string $owner, string $repo): View|JsonResponse|RedirectResponse
    {
        $repository = Repository::withPrivateAndOptedOut()
            ->whereRaw('LOWER(full_name) = ?', [strtolower("{$owner}/{$repo}")])
            ->firstOrFail();

        $run = $repository->syncRuns()->latest('id')->first();

        if ($request->wantsJson()) {
            return response()->json([
                'repository' => $repository->full_name,
                'status' => $run !== null ? $run->status->value : 'unknown',
                'stage' => ($run !== null && $run->current_stage !== null) ? $run->current_stage : 'queued',
                'progress_pct' => $run !== null ? $run->progress_pct : 0,
                'completed' => $repository->last_synced_at !== null && ($run === null || $run->status->value === 'completed'),
                'report_url' => route('repositories.show', ['owner' => $repository->owner, 'repo' => $repository->name]),
            ]);
        }

        if ($repository->last_synced_at !== null && ($run === null || $run->status->value === 'completed')) {
            return redirect()->route('repositories.show', ['owner' => $repository->owner, 'repo' => $repository->name]);
        }

        return view('repositories.importing', [
            'repository' => $repository,
            'syncRun' => $run,
        ]);
    }
}
