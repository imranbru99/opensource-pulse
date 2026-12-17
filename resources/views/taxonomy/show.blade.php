@extends('layouts.app')

@section('title', "{$label} Open-Source Projects — ".__('pulse.app_name'))
@section('meta_description', "Tracked GitHub repositories in {$kind}: {$label}, ranked by transparent health metrics.")
@section('meta_robots', $noindex ? 'noindex, follow' : 'index, follow')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <p class="font-mono text-xs uppercase text-indigo-600 dark:text-indigo-400">{{ $kind }}</p>
    <h1 class="mt-1 text-2xl font-bold">{{ $label }}</h1>

    <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
        @forelse($repositories as $repo)
            <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-2">
                    <a href="{{ route('repositories.show', [$repo->owner, $repo->name]) }}" class="font-mono text-sm font-bold hover:text-indigo-600">{{ $repo->full_name }}</a>
                    <x-score-badge :score="$repo->currentHealthScore" :archived="$repo->is_archived" />
                </div>
                <p class="mt-2 line-clamp-2 text-xs text-slate-600 dark:text-slate-400">{{ $repo->description }}</p>
            </article>
        @empty
            <p class="col-span-full text-sm text-slate-500">{{ __('No public repositories tracked for this listing yet.') }}</p>
        @endforelse
    </div>

    <div class="mt-6">{{ $repositories->links() }}</div>
</div>
@endsection
