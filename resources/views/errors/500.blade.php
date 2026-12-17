@extends('layouts.app')

@section('title', '500 — Server Error')
@section('meta_robots', 'noindex, nofollow')

@section('content')
<section class="mx-auto max-w-2xl px-4 py-20 text-center">
    <p class="font-mono text-sm font-semibold uppercase tracking-wider text-rose-600 dark:text-rose-400">HTTP 500</p>
    <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('Something went wrong') }}</h1>
    <p class="mt-4 text-base text-slate-600 dark:text-slate-300">{{ __('An unexpected error occurred on our end. Please try again shortly.') }}</p>
    <div class="mt-8 flex justify-center gap-4">
        <a href="{{ url('/') }}" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">{{ __('Back to Home') }}</a>
    </div>
</section>
@endsection
