@extends('layouts.app')

@section('title', '429 — Too Many Requests')
@section('meta_robots', 'noindex, nofollow')

@section('content')
<section class="mx-auto max-w-2xl px-4 py-20 text-center">
    <p class="font-mono text-sm font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">HTTP 429</p>
    <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('Rate limit reached') }}</h1>
    <p class="mt-4 text-base text-slate-600 dark:text-slate-300">{{ __('You have made too many requests in a short period. Please wait a moment and try again.') }}</p>
    <div class="mt-8 flex justify-center gap-4">
        <a href="{{ url('/') }}" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">{{ __('Return Home') }}</a>
    </div>
</section>
@endsection
