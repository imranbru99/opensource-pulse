@extends('layouts.app')

@section('title', 'Compare GitHub Repositories — '.__('pulse.app_name'))
@section('meta_description', 'Compare 2 to 4 GitHub repositories side by side on identical time windows for activity, release cadence, responsiveness, and bus factor.')
@section('meta_robots', $hasCustomQuery ? 'noindex, follow' : 'index, follow')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <h1 class="text-2xl font-bold tracking-tight">{{ __('Compare Repositories Side by Side') }}</h1>
    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ __('Compare 2 to 4 public repositories using identical time windows and bot filtering.') }}</p>

    <form method="GET" action="{{ route('compare') }}" class="mt-6 flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
        <label for="compare-repos" class="sr-only">Comma-separated owner/repo list</label>
        <input id="compare-repos" type="text" name="repos" value="{{ collect($compared)->pluck('repository.full_name')->implode(',') }}"
               placeholder="owner/repo1,owner/repo2"
               class="min-w-64 flex-1 rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm dark:border-slate-700 dark:bg-slate-950">
        <select name="window" class="rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs dark:border-slate-700 dark:bg-slate-950">
            @foreach([30, 90, 180, 365] as $w)
                <option value="{{ $w }}" @selected($window === $w)>{{ $w }} days</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Compare</button>
    </form>

    <div class="mt-6 overflow-x-auto rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
            <thead>
                <tr class="bg-slate-50 dark:bg-slate-950/60">
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-slate-500">Metric ({{ $window }}d)</th>
                    @foreach($compared as $item)
                        <th class="px-4 py-3 text-left">
                            <a href="{{ route('repositories.show', [$item['repository']->owner, $item['repository']->name]) }}" class="font-mono text-sm font-bold text-indigo-600 hover:underline dark:text-indigo-400">
                                {{ $item['repository']->full_name }}
                            </a>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                <tr>
                    <td class="px-4 py-3 font-medium">Health Score</td>
                    @foreach($compared as $item)
                        <td class="px-4 py-3"><x-score-badge :score="$item['report']['score']" :archived="$item['repository']->is_archived" /></td>
                    @endforeach
                </tr>
                <tr>
                    <td class="px-4 py-3 font-medium">Stars</td>
                    @foreach($compared as $item)
                        <td class="metric-num px-4 py-3">{{ number_format($item['repository']->stars_count) }}</td>
                    @endforeach
                </tr>
                @foreach([
                    'active_weeks_ratio' => 'Active weeks (%)',
                    'issue_first_response_median_hours' => 'Issue first response (median h)',
                    'pr_time_to_merge_median_hours' => 'PR merge time (median h)',
                    'bus_factor' => 'Bus factor',
                    'days_since_last_release' => 'Days since last release',
                    'hygiene_score' => 'Hygiene score (/100)',
                ] as $mKey => $mLabel)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $mLabel }}</td>
                        @foreach($compared as $item)
                            @php($m = $item['report']['metrics']->get($mKey))
                            <td class="metric-num px-4 py-3">{{ $m?->value !== null ? number_format((float) $m->value, 1) : __('pulse.status.not_enough_data') }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
