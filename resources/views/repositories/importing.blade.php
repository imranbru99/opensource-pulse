@extends('layouts.app')

@section('title', "Importing {$repository->full_name} — ".__('pulse.app_name'))
@section('meta_robots', 'noindex, nofollow')

@section('content')
<section class="mx-auto max-w-xl px-4 py-16 text-center"
         x-data="{
            pct: {{ (int) ($syncRun?->progress_pct ?? 5) }},
            stage: '{{ $syncRun?->current_stage ?? 'queued' }}',
            status: '{{ $syncRun?->status?->value ?? 'queued' }}',
            poll() {
                fetch('{{ route('repositories.importing', [$repository->owner, $repository->name]) }}', { headers: { 'Accept': 'application/json' } })
                    .then(r => r.json())
                    .then(d => {
                        this.pct = d.progress_pct;
                        this.stage = d.stage;
                        this.status = d.status;
                        if (d.completed) { window.location.href = d.report_url; }
                    });
            }
         }"
         x-init="setInterval(() => poll(), 4000)">
    <div class="rounded-2xl border border-slate-200 bg-white p-8 shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <p class="font-mono text-xs uppercase tracking-wider text-indigo-600 dark:text-indigo-400">{{ __('Background Import Pipeline') }}</p>
        <h1 class="mt-2 font-mono text-xl font-bold">{{ $repository->full_name }}</h1>
        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
            {{ __('Backfilling 24 months of commits, releases, issues, PRs, and computing health metrics.') }}
        </p>

        <div class="mt-6 h-3 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
            <div class="h-full rounded-full bg-indigo-600 transition-all duration-500" :style="'width:' + Math.max(5, pct) + '%'"></div>
        </div>
        <p class="mt-3 font-mono text-xs text-slate-500">
            Status: <span x-text="status"></span> · Stage: <span x-text="stage"></span> (<span x-text="pct"></span>%)
        </p>
    </div>
</section>
@endsection
