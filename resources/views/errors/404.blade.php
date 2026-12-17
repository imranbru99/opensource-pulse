@extends('layouts.app')

@section('title', '404 — Not Found')
@section('meta_robots', 'noindex, nofollow')

@section('content')
<section class="mx-auto max-w-2xl px-4 py-20 text-center">
    <p class="font-mono text-sm font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">HTTP 404</p>
    <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('Page or repository not found') }}</h1>
    <p class="mt-4 text-base text-slate-600 dark:text-slate-300">{{ __('The requested page does not exist, has been removed, or is private.') }}</p>
    <div class="mt-8 flex justify-center gap-4">
        <a href="{{ url('/') }}" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">{{ __('Back to Home') }}</a>
        <a href="{{ url('/explore') }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">{{ __('Explore Repositories') }}</a>
    </div>
</section>
@endsection
