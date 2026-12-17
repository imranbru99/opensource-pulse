@extends('layouts.app')

@section('title', 'Trending Open-Source Movers This Week — '.__('pulse.app_name'))
@section('meta_description', 'Weekly fastest-moving GitHub repositories calculated from daily OpenSource Pulse snapshots.')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <h1 class="text-2xl font-bold tracking-tight">{{ __('Trending This Week') }}</h1>
    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">{{ __('Biggest movers calculated directly from 7-day repository snapshots.') }}</p>

    <div class="mt-6 overflow-x-auto rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
            <thead>
                <tr class="bg-slate-50 text-left text-xs uppercase text-slate-500 dark:bg-slate-950/60">
                    <th class="px-4 py-3">Repository</th>
                    <th class="px-4 py-3">Health</th>
                    <th class="px-4 py-3 text-right">Stars</th>
                    <th class="px-4 py-3 text-right">7d Star Delta</th>
                    <th class="px-4 py-3 text-right">7d Score Delta</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($movers as $row)
                    <tr>
                        <td class="px-4 py-3">
                            <a href="{{ route('repositories.show', [$row['repository']->owner, $row['repository']->name]) }}" class="font-mono font-bold text-indigo-600 hover:underline dark:text-indigo-400">{{ $row['repository']->full_name }}</a>
                            <p class="text-xs text-slate-500">{{ $row['repository']->language }}</p>
                        </td>
                        <td class="px-4 py-3"><x-score-badge :score="$row['repository']->currentHealthScore" :archived="$row['repository']->is_archived" /></td>
                        <td class="metric-num px-4 py-3 text-right">{{ number_format($row['repository']->stars_count) }}</td>
                        <td class="metric-num px-4 py-3 text-right font-semibold {{ $row['star_delta'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                            {{ $row['star_delta'] >= 0 ? '+' : '' }}{{ number_format($row['star_delta']) }}
                        </td>
                        <td class="metric-num px-4 py-3 text-right">
                            {{ $row['score_delta'] !== null ? (($row['score_delta'] >= 0 ? '+' : '').number_format($row['score_delta'], 1)) : '—' }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">{{ __('No snapshot movers recorded yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
