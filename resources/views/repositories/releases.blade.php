@extends('layouts.app')

@section('title', "{$repository->full_name} Releases — ".__('pulse.app_name'))
@section('meta_description', "Release history, SemVer mix, and cadence analytics for {$repository->full_name}.")

@section('content')
<div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-5 dark:border-slate-800">
        <div>
            <a href="{{ route('repositories.show', [$repository->owner, $repository->name]) }}" class="font-mono text-xs text-indigo-600 hover:underline dark:text-indigo-400">← {{ $repository->full_name }}</a>
            <h1 class="mt-1 text-2xl font-bold">{{ __('Release History & Cadence') }}</h1>
        </div>
        <a href="{{ route('repositories.releases.rss', [$repository->owner, $repository->name]) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold dark:border-slate-700">RSS Feed</a>
    </div>

    <div class="mt-6 space-y-4">
        @forelse($releases as $rel)
            <article class="rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-mono text-lg font-bold">{{ $rel->name ?: $rel->tag_name }}</h2>
                    <span class="font-mono text-xs text-slate-500">{{ $rel->published_at?->toDateString() }} · {{ number_format($rel->total_downloads) }} downloads</span>
                </div>
                @if($rel->body_html_sanitized)
                    <div class="prose prose-sm mt-3 max-w-none dark:prose-invert">{!! $rel->body_html_sanitized !!}</div>
                @endif
            </article>
        @empty
            <p class="text-sm text-slate-500">{{ __('No releases recorded yet.') }}</p>
        @endforelse
    </div>

    <div class="mt-6">{{ $releases->links() }}</div>
</div>
@endsection
