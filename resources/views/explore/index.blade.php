@extends('layouts.app')

@section('title', 'Explore Open-Source Repositories — '.__('pulse.app_name'))
@section('meta_description', 'Filter tracked GitHub repositories by language, topic, license, and transparent health score.')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('Explore Repositories') }}</h1>

    <form method="GET" action="{{ route('explore') }}" class="mt-6 grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-6 dark:border-slate-800 dark:bg-slate-900">
        <input type="text" name="q" value="{{ $filters['search'] }}" placeholder="Search owner/repo..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
        <select name="language" class="rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
            <option value="">All languages</option>
            @foreach($languages as $lang)
                <option value="{{ $lang }}" @selected(strcasecmp($filters['language'], $lang) === 0)>{{ $lang }}</option>
            @endforeach
        </select>
        <input type="text" name="topic" value="{{ $filters['topic'] }}" placeholder="Topic (e.g. php)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
        <select name="license" class="rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
            <option value="">All licenses</option>
            @foreach($licenses as $lic)
                <option value="{{ $lic }}" @selected($filters['license'] === $lic)>{{ $lic }}</option>
            @endforeach
        </select>
        <select name="sort" class="rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950">
            <option value="score" @selected($filters['sort'] === 'score')>Sort: Health Score</option>
            <option value="stars" @selected($filters['sort'] === 'stars')>Sort: Stars</option>
            <option value="recent" @selected($filters['sort'] === 'recent')>Sort: Recently Pushed</option>
        </select>
        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Filter</button>
    </form>

    <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
        @forelse($repositories as $repo)
            <article class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <a href="{{ route('repositories.show', [$repo->owner, $repo->name]) }}" class="font-mono text-sm font-bold hover:text-indigo-600 dark:hover:text-indigo-400">{{ $repo->full_name }}</a>
                        <x-score-badge :score="$repo->currentHealthScore" :archived="$repo->is_archived" />
                    </div>
                    <p class="mt-2 line-clamp-2 text-sm text-slate-600 dark:text-slate-400">{{ $repo->description }}</p>
                </div>
                <div class="mt-4 flex flex-wrap gap-3 border-t border-slate-100 pt-3 font-mono text-xs text-slate-500 dark:border-slate-800">
                    <span>★ {{ number_format($repo->stars_count) }}</span>
                    @if($repo->language) <span>{{ $repo->language }}</span> @endif
                    @if($repo->license_spdx) <span>{{ $repo->license_spdx }}</span> @endif
                </div>
            </article>
        @empty
            <p class="col-span-full rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 dark:border-slate-800 dark:bg-slate-900">
                {{ __('No public repositories matched your filters.') }}
            </p>
        @endforelse
    </div>

    <div class="mt-6">{{ $repositories->links() }}</div>
</div>
@endsection
