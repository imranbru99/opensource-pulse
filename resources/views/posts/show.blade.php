@extends('layouts.app')

@section('title', "{$post->title} — ".__('pulse.app_name'))
@section('meta_description', $post->meta_description ?: $post->excerpt ?: $post->title)

@section('content')
<article class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
    <p class="font-mono text-xs text-indigo-600 dark:text-indigo-400">{{ strtoupper($post->type) }} · {{ $post->published_at?->toDateString() }}</p>
    <h1 class="mt-2 text-3xl font-extrabold tracking-tight">{{ $post->title }}</h1>
    <div class="prose prose-slate mt-6 max-w-none dark:prose-invert">{!! $post->body_html_sanitized !!}</div>
</article>
@endsection
