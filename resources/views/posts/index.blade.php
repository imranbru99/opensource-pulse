@extends('layouts.app')

@section('title', "{$title} — ".__('pulse.app_name'))
@section('meta_description', "Latest {$title} updates from OpenSource Pulse.")

@section('content')
<div class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-extrabold tracking-tight">{{ $title }}</h1>
    <div class="mt-8 space-y-6">
        @forelse($posts as $post)
            <article class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <p class="font-mono text-xs text-slate-500">{{ $post->published_at?->toDateString() }}</p>
                <h2 class="mt-1 text-xl font-bold">
                    <a href="{{ route('blog.show', $post->slug) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400">{{ $post->title }}</a>
                </h2>
                @if($post->excerpt)
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ $post->excerpt }}</p>
                @endif
            </article>
        @empty
            <p class="text-sm text-slate-500">{{ __('No published posts yet.') }}</p>
        @endforelse
    </div>
    <div class="mt-6">{{ $posts->links() }}</div>
</div>
@endsection
