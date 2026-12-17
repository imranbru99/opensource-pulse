@extends('layouts.app')

@section('title', 'Documentation — '.__('pulse.app_name'))
@section('meta_description', 'Guides for using OpenSource Pulse, understanding metrics, embedding badges, and integrating the REST API.')

@section('content')
<article class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-extrabold tracking-tight">{{ __('Documentation') }}</h1>
    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <a href="{{ route('scoring') }}" class="rounded-xl border border-slate-200 bg-white p-5 hover:border-indigo-400 dark:border-slate-800 dark:bg-slate-900">
            <h2 class="font-bold">Scoring Formulas</h2>
            <p class="mt-1 text-xs text-slate-500">Normalization curves, thresholds, and maintenance mode.</p>
        </a>
        <a href="{{ route('docs.api') }}" class="rounded-xl border border-slate-200 bg-white p-5 hover:border-indigo-400 dark:border-slate-800 dark:bg-slate-900">
            <h2 class="font-bold">REST API v1</h2>
            <p class="mt-1 text-xs text-slate-500">Sanctum tokens, endpoints, pagination, OpenAPI 3.1.</p>
        </a>
        <a href="{{ route('self-hosting') }}" class="rounded-xl border border-slate-200 bg-white p-5 hover:border-indigo-400 dark:border-slate-800 dark:bg-slate-900">
            <h2 class="font-bold">Self-Hosting</h2>
            <p class="mt-1 text-xs text-slate-500">Docker Compose & Nginx VPS production deployment.</p>
        </a>
    </div>
</article>
@endsection
