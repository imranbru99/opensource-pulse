@extends('layouts.app')

@section('title', 'REST API v1 Documentation — '.__('pulse.app_name'))
@section('meta_description', 'OpenSource Pulse REST API v1 endpoints, Sanctum authentication, rate limits, and OpenAPI 3.1 schema.')

@section('content')
<article class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl font-extrabold tracking-tight">{{ __('REST API v1') }}</h1>
        <a href="{{ url('/api/v1/openapi.json') }}" class="rounded-lg border border-indigo-300 bg-indigo-50 px-3 py-1.5 font-mono text-xs font-semibold text-indigo-700 dark:border-indigo-800 dark:bg-indigo-950 dark:text-indigo-300">OpenAPI 3.1 JSON</a>
    </div>
    <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">{{ __('Authenticate with a Sanctum personal access token via Authorization: Bearer <token>. Public repository read endpoints also support rate-limited anonymous access.') }}</p>

    <div class="mt-6 space-y-3 font-mono text-xs">
        @foreach([
            ['GET', '/api/v1/repositories', 'Paginated public repositories with filters'],
            ['GET', '/api/v1/repositories/{owner}/{repo}', 'Repository metadata, freshness, and current health score'],
            ['GET', '/api/v1/repositories/{owner}/{repo}/metrics?window=90&exclude_bots=1', 'Precomputed metrics with definitions & sample sizes'],
            ['GET', '/api/v1/repositories/{owner}/{repo}/releases', 'Paginated releases, semver metadata, and asset download counts'],
            ['GET', '/api/v1/repositories/{owner}/{repo}/scores', 'Historical health scores with formula_version'],
            ['POST', '/api/v1/repositories/{owner}/{repo}/sync', 'Queue manual resync (Sanctum token required)'],
        ] as [$method, $path, $desc])
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                <div>
                    <span class="rounded bg-indigo-600 px-2 py-0.5 font-bold text-white">{{ $method }}</span>
                    <span class="ml-2 font-semibold text-slate-900 dark:text-white">{{ $path }}</span>
                </div>
                <span class="font-sans text-slate-600 dark:text-slate-400">{{ $desc }}</span>
            </div>
        @endforeach
    </div>
</article>
@endsection
