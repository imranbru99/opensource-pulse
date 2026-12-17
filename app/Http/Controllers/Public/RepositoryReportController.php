<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Domain\Releases\Services\ReleaseRssBuilder;
use App\Domain\Reports\Services\CsvExporter;
use App\Domain\Reports\Services\RepositoryReportDataService;
use App\Domain\Reports\Services\SvgAndPdfReportService;
use App\Domain\Repositories\Actions\ImportRepositoryAction;
use App\Domain\Repositories\Enums\SyncTier;
use App\Http\Controllers\Controller;
use App\Models\Repository;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RepositoryReportController extends Controller
{
    public function __construct(
        private readonly RepositoryReportDataService $reportData,
        private readonly CsvExporter $csvExporter,
        private readonly ReleaseRssBuilder $rssBuilder,
        private readonly SvgAndPdfReportService $svgPdf,
    ) {}

    public function show(Request $request, string $owner, string $repo): View|RedirectResponse
    {
        $resolved = $this->resolveRepository($owner, $repo, $request->user());
        if ($resolved instanceof RedirectResponse) {
            return $resolved;
        }

        $window = (int) $request->integer('window', 90);
        if (! in_array($window, [30, 90, 180, 365], true)) {
            $window = 90;
        }
        $excludeBots = ! $request->boolean('include_bots');
        $tab = (string) $request->string('tab', 'overview');
        if (! in_array($tab, ['overview', 'activity', 'releases', 'contributors', 'issues', 'hygiene'], true)) {
            $tab = 'overview';
        }

        // Throttled view tracking -> upgrades Cold repos to Warm
        $viewCacheKey = "repo:viewed:{$resolved->id}";
        if (! Cache::has($viewCacheKey)) {
            Cache::put($viewCacheKey, true, 900);
            $updates = ['last_viewed_at' => now()];
            if ($resolved->sync_tier === SyncTier::Cold) {
                $updates['sync_tier'] = SyncTier::Warm;
            }
            Repository::withPrivateAndOptedOut()->whereKey($resolved->id)->update($updates);
        }

        $report = $this->reportData->getReportData($resolved, $window, $excludeBots, $request->user());

        return view('repositories.show', [
            'repository' => $resolved,
            'report' => $report,
            'window' => $window,
            'excludeBots' => $excludeBots,
            'tab' => $tab,
        ]);
    }

    public function releases(Request $request, string $owner, string $repo): View|RedirectResponse
    {
        $resolved = $this->resolveRepository($owner, $repo, $request->user());
        if ($resolved instanceof RedirectResponse) {
            return $resolved;
        }

        $releases = $resolved->releases()
            ->where('is_draft', false)
            ->with(['assets', 'author'])
            ->orderByDesc('published_at')
            ->paginate(20);

        $report = $this->reportData->getReportData($resolved, 365, true, $request->user());

        return view('repositories.releases', [
            'repository' => $resolved,
            'releases' => $releases,
            'report' => $report,
        ]);
    }

    public function releasesRss(Request $request, string $owner, string $repo): Response|RedirectResponse
    {
        $resolved = $this->resolveRepository($owner, $repo, $request->user());
        if ($resolved instanceof RedirectResponse) {
            return $resolved;
        }

        abort_if($resolved->isPrivate(), 404);

        $xml = Cache::remember("repo:rss:{$resolved->id}", 1800, fn (): string => $this->rssBuilder->build($resolved));

        return response($xml, 200, [
            'Content-Type' => 'application/rss+xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=1800',
        ]);
    }

    public function exportCsv(Request $request, string $owner, string $repo): Response|RedirectResponse
    {
        $resolved = $this->resolveRepository($owner, $repo, $request->user());
        if ($resolved instanceof RedirectResponse) {
            return $resolved;
        }

        $window = in_array($request->integer('window', 90), [30, 90, 180, 365], true) ? $request->integer('window', 90) : 90;
        $excludeBots = ! $request->boolean('include_bots');
        $csv = $this->csvExporter->exportMetricsCsv($resolved, $window, $excludeBots);
        $filename = str_replace('/', '-', $resolved->full_name)."-metrics-{$window}d.csv";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function exportPdf(Request $request, string $owner, string $repo): Response|RedirectResponse
    {
        $resolved = $this->resolveRepository($owner, $repo, $request->user());
        if ($resolved instanceof RedirectResponse) {
            return $resolved;
        }

        $report = $this->reportData->getReportData($resolved, 90, true, $request->user());
        $pdf = $this->svgPdf->renderPdfReport($resolved, $report);
        $filename = str_replace('/', '-', $resolved->full_name).'-pulse-report.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }

    public function scoreBadge(string $owner, string $repo): Response
    {
        $repository = Repository::query()->whereRaw('LOWER(full_name) = ?', [strtolower("{$owner}/{$repo}")])->with('currentHealthScore')->firstOrFail();

        $svg = Cache::remember("repo:badge:score:{$repository->id}", 1800, fn (): string => $this->svgPdf->renderScoreBadgeSvg($repository));
        $etag = '"'.sha1($svg).'"';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=1800, stale-while-revalidate=3600',
            'ETag' => $etag,
        ]);
    }

    public function releaseBadge(string $owner, string $repo): Response
    {
        $repository = Repository::query()->whereRaw('LOWER(full_name) = ?', [strtolower("{$owner}/{$repo}")])->firstOrFail();

        $svg = Cache::remember("repo:badge:release:{$repository->id}", 1800, fn (): string => $this->svgPdf->renderReleaseAgeBadgeSvg($repository));

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=1800, stale-while-revalidate=3600',
            'ETag' => '"'.sha1($svg).'"',
        ]);
    }

    public function embedCard(string $owner, string $repo): View
    {
        $repository = Repository::query()->whereRaw('LOWER(full_name) = ?', [strtolower("{$owner}/{$repo}")])->with('currentHealthScore')->firstOrFail();

        return view('repositories.embed', [
            'repository' => $repository,
            'score' => $repository->currentHealthScore,
        ]);
    }

    public function ogImage(string $owner, string $repo): Response
    {
        $repository = Repository::query()->whereRaw('LOWER(full_name) = ?', [strtolower("{$owner}/{$repo}")])->with('currentHealthScore')->firstOrFail();
        $png = Cache::remember("repo:og:{$repository->id}", 3600, fn (): string => $this->svgPdf->renderOgPng($repository));

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function manualResync(Request $request, string $owner, string $repo, ImportRepositoryAction $importer): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $resolved = $this->resolveRepository($owner, $repo, $user);
        if ($resolved instanceof RedirectResponse) {
            return $resolved;
        }

        Gate::authorize('triggerSync', $resolved);

        if (! $user->isAdmin()) {
            $cooldownMins = $user->isMaintainer()
                ? (int) config('pulse.sync.manual_cooldown_maintainer_minutes', 5)
                : (int) config('pulse.sync.manual_cooldown_user_minutes', 15);
            $key = "resync:cooldown:{$resolved->id}:{$user->id}";
            if (Cache::has($key)) {
                return back()->withErrors(['sync' => "Please wait {$cooldownMins} minutes between manual resync requests."]);
            }
            Cache::put($key, true, $cooldownMins * 60);
        }

        $importer->execute($resolved->full_name, $user, $resolved->isPrivate());

        return redirect()->route('repositories.importing', ['owner' => $resolved->owner, 'repo' => $resolved->name])
            ->with('status', __('Sync queued. Tracking progress below.'));
    }

    private function resolveRepository(string $owner, string $repo, ?User $user): Repository|RedirectResponse
    {
        $fullName = strtolower("{$owner}/{$repo}");

        $repository = Repository::withPrivateAndOptedOut()
            ->whereRaw('LOWER(full_name) = ?', [$fullName])
            ->first();

        if ($repository === null) {
            // Check previous_full_names for 301 rename/transfer redirect
            $renamed = Repository::query()
                ->whereNotNull('previous_full_names')
                ->get()
                ->first(fn (Repository $r): bool => in_array($fullName, array_map('strtolower', $r->previous_full_names ?? []), true));

            if ($renamed !== null) {
                return redirect()->route('repositories.show', ['owner' => $renamed->owner, 'repo' => $renamed->name], 301);
            }

            abort(404);
        }

        if (! Gate::forUser($user)->allows('view', $repository)) {
            abort(404);
        }

        return $repository;
    }
}
