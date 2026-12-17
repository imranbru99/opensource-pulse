@extends('layouts.app')

@section('title', 'How Health Scoring Works — '.__('pulse.app_name'))
@section('meta_description', 'Full mathematical specification, category weights, maintenance mode rules, and limitations of OpenSource Pulse health scoring.')

@section('content')
<article class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
    <span class="font-mono text-xs font-semibold uppercase text-indigo-600 dark:text-indigo-400">Active Formula {{ $formula->version }}</span>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight">{{ __('How OpenSource Pulse Scoring Works') }}</h1>
    <p class="mt-3 text-base text-slate-600 dark:text-slate-300">
        {{ __('Every score is reproducible, versioned, and based on medians (p50) and p75 percentiles rather than distortion-prone averages. We score repositories only — never individual people.') }}
    </p>

    <div class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
        <h2 class="text-lg font-bold">{{ __('Category Weights') }} ({{ $formula->version }})</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                <thead>
                    <tr class="text-left text-xs uppercase text-slate-500">
                        <th class="py-2">Category</th>
                        <th class="py-2 text-right">Standard Weight</th>
                        <th class="py-2 text-right">Maintenance Mode Weight</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach([
                        'activity' => 'Activity',
                        'responsiveness' => 'Responsiveness',
                        'contributor_resilience' => 'Contributor Resilience',
                        'release_reliability' => 'Release Reliability',
                        'hygiene' => 'Project Hygiene',
                    ] as $key => $label)
                        <tr>
                            <td class="py-2.5 font-medium">{{ $label }}</td>
                            <td class="metric-num py-2.5 text-right font-semibold">{{ $formula->weights[$key] ?? 0 }}%</td>
                            <td class="metric-num py-2.5 text-right">{{ $formula->thresholds['maintenance_weights'][$key] ?? $formula->weights[$key] ?? 0 }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-bold">{{ __('60% Coverage & Missing Signals') }}</h3>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                {{ __('Sub-metrics below their minimum sample size are omitted and remaining signals are proportionally reweighted. Below 60% data coverage, we display "Insufficient data" and omit the numeric score.') }}
            </p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <h3 class="font-bold">{{ __('Maintenance Mode & Archived Repos') }}</h3>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                {{ __('Mature, stable libraries with fast maintainer response and >=70% hygiene receive Maintenance Mode weights so low commit churn is not penalized. Archived repositories are labelled Archived and never scored.') }}
            </p>
        </div>
    </div>
</article>
@endsection
