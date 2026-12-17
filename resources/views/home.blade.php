@extends('layouts.app')

@section('title', __('pulse.app_name').' — '.__('pulse.tagline'))
@section('meta_description', 'Analyze GitHub repository activity, release reliability, maintainer responsiveness, and contributor resilience with open, versioned scoring formulas.')

@section('content')
<section class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900/40">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
        <div class="mx-auto max-w-3xl text-center">
            <span class="inline-flex items-center gap-2 rounded-full border border-indigo-200 bg-indigo-50 px-3 py-1 font-mono text-xs font-medium text-indigo-700 dark:border-indigo-900 dark:bg-indigo-950/60 dark:text-indigo-300">
                MIT Licensed · Formula v1.0 · Zero Black Boxes
            </span>
            <h1 class="mt-6 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-5xl dark:text-white">
                {{ __('Know whether a GitHub repository is truly healthy.') }}
            </h1>
            <p class="mt-4 text-base text-slate-600 sm:text-lg dark:text-slate-300">
                {{ __('Medians over averages, maintenance-mode fairness, bus-factor resilience, and release reliability — backed by public formulas and daily snapshots.') }}
            </p>

            <form method="POST" action="{{ route('search.import') }}" class="mx-auto mt-8 flex max-w-xl flex-col gap-3 sm:flex-row">
                @csrf
                <label for="repo-search" class="sr-only">GitHub repository (owner/repo or URL)</label>
                <input id="repo-search"
                       name="repository"
                       type="text"
                       required
                       value="{{ old('repository') }}"
                       placeholder="owner/repo or https://github.com/owner/repo"
                       class="flex-1 rounded-lg border border-slate-300 bg-white px-4 py-3 font-mono text-sm text-slate-900 shadow-xs placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-white">
                <button type="submit" class="rounded-lg bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-xs hover:bg-indigo-500">
                    {{ __('Analyze Repository') }}
                </button>
            </form>
            <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                {{ __('Untracked public repositories are queued automatically in the background with live progress.') }}
            </p>
        </div>

        @if($exampleRepo)
            <div class="mx-auto mt-12 max-w-4xl rounded-2xl border border-slate-200 bg-slate-50 p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">{{ __('Live Example Report') }}</p>
                        <a href="{{ route('repositories.show', [$exampleRepo->owner, $exampleRepo->name]) }}" class="mt-1 block font-mono text-lg font-bold text-slate-900 hover:text-indigo-600 dark:text-white dark:hover:text-indigo-400">
                            {{ $exampleRepo->full_name }}
                        </a>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ $exampleRepo->description }}</p>
                    </div>
                    <x-score-badge :score="$exampleRepo->currentHealthScore" :archived="$exampleRepo->is_archived" />
                </div>
                <div class="mt-5 grid grid-cols-2 gap-4 border-t border-slate-200 pt-4 sm:grid-cols-4 dark:border-slate-800">
                    <div>
                        <p class="text-xs text-slate-500">Stars</p>
                        <p class="metric-num mt-0.5 text-lg font-bold">{{ number_format($exampleRepo->stars_count) }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Activity</p>
                        <p class="metric-num mt-0.5 text-lg font-bold">{{ $exampleRepo->currentHealthScore?->activity_score !== null ? number_format($exampleRepo->currentHealthScore->activity_score, 1) : 'N/A' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Responsiveness</p>
                        <p class="metric-num mt-0.5 text-lg font-bold">{{ $exampleRepo->currentHealthScore?->responsiveness_score !== null ? number_format($exampleRepo->currentHealthScore->responsiveness_score, 1) : 'N/A' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Resilience</p>
                        <p class="metric-num mt-0.5 text-lg font-bold">{{ $exampleRepo->currentHealthScore?->contributor_resilience_score !== null ? number_format($exampleRepo->currentHealthScore->contributor_resilience_score, 1) : 'N/A' }}</p>
                    </div>
                </div>
            </div>
        @endif
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
    <h2 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('Five questions every dependency decision needs answered') }}</h2>
    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
        @foreach([
            ['1. Is it alive?', 'Active commit weeks, days since last commit, and merged PR throughput.'],
            ['2. Reliable releases?', 'SemVer discipline, cadence dispersion, download trends, and tag fallback.'],
            ['3. Fast maintainers?', 'Median & p75 first human response, PR review speed, and stale backlog ratio.'],
            ['4. Bus factor risk?', 'Smallest author count covering 50% of non-merge commits, plus retention cohorts.'],
            ['5. Improving or fading?', 'Daily snapshot history and maintenance-mode recognition for stable libraries.'],
        ] as [$q, $desc])
            <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">{{ $q }}</h3>
                <p class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-400">{{ $desc }}</p>
            </div>
        @endforeach
    </div>
</section>

@if($featured->isNotEmpty())
<section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between">
        <h2 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('Featured Repositories') }}</h2>
        <a href="{{ route('explore') }}" class="text-sm font-semibold text-indigo-600 hover:underline dark:text-indigo-400">{{ __('Explore all') }} →</a>
    </div>
    <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
        @foreach($featured as $repo)
            <article class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 transition hover:border-indigo-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-700">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <a href="{{ route('repositories.show', [$repo->owner, $repo->name]) }}" class="font-mono text-sm font-bold text-slate-900 hover:text-indigo-600 dark:text-white dark:hover:text-indigo-400">
                            {{ $repo->full_name }}
                        </a>
                        <x-score-badge :score="$repo->currentHealthScore" :archived="$repo->is_archived" />
                    </div>
                    <p class="mt-2 line-clamp-2 text-sm text-slate-600 dark:text-slate-400">{{ $repo->description }}</p>
                </div>
                <div class="mt-4 flex items-center gap-4 border-t border-slate-100 pt-3 font-mono text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                    <span>★ {{ number_format($repo->stars_count) }}</span>
                    @if($repo->language)
                        <span>{{ $repo->language }}</span>
                    @endif
                    @if($repo->license_spdx)
                        <span>{{ $repo->license_spdx }}</span>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
</section>
@endif
@endsection
