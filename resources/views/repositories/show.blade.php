@extends('layouts.app')

@section('title', "{$repository->full_name} Health Report — ".__('pulse.app_name'))
@section('meta_description', "GitHub repository health analysis for {$repository->full_name}: activity, release cadence, maintainer responsiveness, and contributor resilience.")
@section('og_image', route('og.image', [$repository->owner, $repository->name]))

@php
    $score = $report['score'];
    $metrics = $report['metrics'];
    $defs = $report['definitions'];
    $val = static function (string $key) use ($metrics, $defs): string {
        $m = $metrics->get($key);
        if ($m === null || $m->value === null) {
            return __('pulse.status.not_enough_data');
        }
        $unit = $defs[$key]['unit'] ?? '';
        return number_format((float) $m->value, $unit === '' && floor((float) $m->value) == (float) $m->value ? 0 : 1).$unit;
    };
    $p75 = static function (string $key) use ($metrics, $defs): ?string {
        $m = $metrics->get($key);
        if ($m === null || $m->value_p75 === null) {
            return null;
        }
        return number_format((float) $m->value_p75, 1).($defs[$key]['unit'] ?? '');
    };
@endphp

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8" x-data="{ tab: '{{ $tab }}', copied: false }">
    {{-- Header --}}
    <div class="flex flex-col justify-between gap-4 border-b border-slate-200 pb-6 lg:flex-row lg:items-start dark:border-slate-800">
        <div>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-mono text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl dark:text-white">{{ $repository->full_name }}</h1>
                <x-score-badge :score="$score" :archived="$repository->is_archived" />
                @if($score?->maintenance_mode)
                    <span class="rounded-full border border-indigo-300 bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-800 dark:border-indigo-800 dark:bg-indigo-950 dark:text-indigo-300">
                        {{ __('Maintenance Mode (Stable)') }}
                    </span>
                @endif
            </div>
            @if($repository->description)
                <p class="mt-2 max-w-3xl text-sm text-slate-600 dark:text-slate-300">{{ $repository->description }}</p>
            @endif
            <div class="mt-3 flex flex-wrap items-center gap-4 font-mono text-xs text-slate-500 dark:text-slate-400">
                <span>★ {{ number_format($repository->stars_count) }}</span>
                <span>Forks: {{ number_format($repository->forks_count) }}</span>
                @if($repository->language)
                    <a href="{{ route('languages.show', strtolower($repository->language)) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400">{{ $repository->language }}</a>
                @endif
                @if($repository->license_spdx)
                    <span>License: {{ $repository->license_spdx }}</span>
                @endif
                <span>
                    {{ $repository->last_synced_at ? __('pulse.metrics.last_synced', ['time' => $repository->last_synced_at->diffForHumans()]) : __('pulse.metrics.never_synced') }}
                </span>
                @if($repository->tracking_started_at)
                    <span>{{ __('pulse.metrics.tracking_since', ['date' => $repository->tracking_started_at->toDateString()]) }}</span>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('repositories.export.csv', [$repository->owner, $repository->name, 'window' => $window]) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">CSV</a>
            <a href="{{ route('repositories.export.pdf', [$repository->owner, $repository->name]) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">PDF Report</a>
            <a href="{{ route('compare', ['repos' => $repository->full_name]) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">Compare</a>
            @auth
                <form method="POST" action="{{ route('repositories.resync', [$repository->owner, $repository->name]) }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-500">Request Sync</button>
                </form>
            @endauth
        </div>
    </div>

    {{-- Filters & Tabs --}}
    <div class="mt-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div role="tablist" aria-label="Report sections" class="flex flex-wrap gap-1 rounded-xl border border-slate-200 bg-white p-1 dark:border-slate-800 dark:bg-slate-900">
            @foreach(['overview' => 'Overview', 'activity' => 'Activity', 'releases' => 'Releases', 'contributors' => 'Contributors', 'issues' => 'Issues & PRs', 'hygiene' => 'Hygiene'] as $key => $label)
                <button type="button"
                        role="tab"
                        :aria-selected="(tab === '{{ $key }}').toString()"
                        @click="tab = '{{ $key }}'"
                        :class="tab === '{{ $key }}' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <form method="GET" action="{{ route('repositories.show', [$repository->owner, $repository->name]) }}" class="flex flex-wrap items-center gap-2 text-xs">
            <label for="window-select" class="sr-only">Time window</label>
            <select id="window-select" name="window" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs dark:border-slate-700 dark:bg-slate-900">
                @foreach([30, 90, 180, 365] as $w)
                    <option value="{{ $w }}" @selected($window === $w)>{{ __('pulse.metrics.window_days', ['days' => $w]) }}</option>
                @endforeach
            </select>
            <label class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 dark:border-slate-700 dark:bg-slate-900">
                <input type="checkbox" name="include_bots" value="1" @checked(! $excludeBots) onchange="this.form.submit()">
                <span>{{ __('Include bots') }}</span>
            </label>
        </form>
    </div>

    {{-- TAB: OVERVIEW --}}
    <div x-show="tab === 'overview'" class="mt-6 space-y-6">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Health Score') }} ({{ $score?->formula_version ?? 'v1.0' }})</p>
                <div class="mt-3 flex items-baseline gap-3">
                    <span class="metric-num text-5xl font-extrabold text-slate-900 dark:text-white">
                        {{ $score?->overall_score !== null ? number_format($score->overall_score, 1) : '—' }}
                    </span>
                    <span class="text-sm text-slate-500">/ 100</span>
                </div>
                <p class="mt-2 text-xs text-slate-600 dark:text-slate-400">
                    @if($repository->is_archived)
                        {{ __('Archived repositories are not scored.') }}
                    @elseif($score === null || $score->overall_score === null)
                        {{ __('Insufficient data (<60% signal coverage).') }}
                    @else
                        {{ __('pulse.metrics.data_coverage', ['pct' => number_format($score->data_coverage_pct, 0)]) }} · {{ __('pulse.metrics.window_days', ['days' => 90]) }} · {{ $excludeBots ? __('pulse.metrics.bots_excluded') : __('pulse.metrics.bots_included') }}
                    @endif
                </p>

                <div class="mt-5 space-y-3">
                    @foreach([
                        ['Activity', $score?->activity_score],
                        ['Responsiveness', $score?->responsiveness_score],
                        ['Contributor resilience', $score?->contributor_resilience_score],
                        ['Release reliability', $score?->release_reliability_score],
                        ['Project hygiene', $score?->hygiene_score],
                    ] as [$catName, $catVal])
                        <div>
                            <div class="flex justify-between text-xs">
                                <span class="font-medium text-slate-700 dark:text-slate-300">{{ $catName }}</span>
                                <span class="metric-num font-semibold">{{ $catVal !== null ? number_format($catVal, 1) : __('pulse.status.not_enough_data') }}</span>
                            </div>
                            <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                <div class="h-full rounded-full bg-indigo-600" style="width: {{ $catVal !== null ? min(100, max(0, $catVal)) : 0 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-2 dark:border-slate-800 dark:bg-slate-900">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('Why this score') }}</h2>
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">{{ __('Strongest Factors') }}</h3>
                        <ul class="mt-2 space-y-2 text-sm">
                            @forelse($score?->explanation['strongest_factors'] ?? [] as $f)
                                <li class="flex items-center justify-between rounded-lg border border-emerald-200/70 bg-emerald-50/50 px-3 py-2 dark:border-emerald-900 dark:bg-emerald-950/30">
                                    <span>{{ $f['label'] ?? $f['key'] }}</span>
                                    <span class="metric-num font-semibold text-emerald-700 dark:text-emerald-300">{{ number_format((float) ($f['score'] ?? 0), 1) }}</span>
                                </li>
                            @empty
                                <li class="text-xs text-slate-500">{{ __('pulse.status.not_enough_data') }}</li>
                            @endforelse
                        </ul>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-amber-700 dark:text-amber-400">{{ __('Areas to Watch') }}</h3>
                        <ul class="mt-2 space-y-2 text-sm">
                            @forelse($score?->explanation['weakest_factors'] ?? [] as $f)
                                <li class="flex items-center justify-between rounded-lg border border-amber-200/70 bg-amber-50/50 px-3 py-2 dark:border-amber-900 dark:bg-amber-950/30">
                                    <span>{{ $f['label'] ?? $f['key'] }}</span>
                                    <span class="metric-num font-semibold text-amber-700 dark:text-amber-300">{{ number_format((float) ($f['score'] ?? 0), 1) }}</span>
                                </li>
                            @empty
                                <li class="text-xs text-slate-500">{{ __('No weak signals flagged.') }}</li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                @if($report['ai_insight'])
                    <div class="mt-6 rounded-xl border border-indigo-200 bg-indigo-50/50 p-4 dark:border-indigo-900 dark:bg-indigo-950/30">
                        <p class="text-xs font-semibold uppercase tracking-wider text-indigo-700 dark:text-indigo-300">{{ __('AI-Generated Summary (Computed Metrics Only)') }}</p>
                        <div class="prose prose-sm mt-2 max-w-none dark:prose-invert">{!! $report['ai_insight']->summary_html_sanitized !!}</div>
                    </div>
                @endif

                <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950/60">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">{{ __('README Badge Snippet') }}</p>
                        <img src="{{ route('badges.score', [$repository->owner, $repository->name]) }}" alt="Pulse Health Score Badge" height="20">
                    </div>
                    <pre class="mt-2 overflow-x-auto rounded bg-slate-900 p-2 font-mono text-xs text-slate-200">[![OpenSource Pulse]({{ route('badges.score', [$repository->owner, $repository->name]) }})]({{ route('repositories.show', [$repository->owner, $repository->name]) }})</pre>
                </div>
            </div>
        </div>

        {{-- Star & Snapshot Trend Chart with Text Summary --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ __('Star Trend (Daily Snapshots)') }}</h2>
                <span class="font-mono text-xs text-slate-500">{{ $repository->tracking_started_at ? __('pulse.metrics.tracking_since', ['date' => $repository->tracking_started_at->toDateString()]) : '' }}</span>
            </div>
            <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                {{ __('Text summary: Tracked across :count daily snapshots; currently at :stars stars and :forks forks.', ['count' => $report['snapshots']->count(), 'stars' => number_format($repository->stars_count), 'forks' => number_format($repository->forks_count)]) }}
            </p>
            <div id="pulse-stars-chart" class="mt-4 h-64 w-full" aria-label="Daily star trend chart"></div>
        </div>
    </div>

    {{-- TAB: ACTIVITY --}}
    <div x-show="tab === 'activity'" x-cloak class="mt-6 space-y-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach(['commits_count', 'active_weeks_ratio', 'unique_active_authors', 'days_since_last_commit'] as $k)
                <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <p class="text-xs font-medium text-slate-500" title="{{ $defs[$k]['definition'] ?? '' }}">{{ $defs[$k]['label'] ?? $k }}</p>
                    <p class="metric-num mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ $val($k) }}</p>
                    <p class="mt-2 text-xs text-slate-500">{{ $defs[$k]['definition'] ?? '' }}</p>
                </div>
            @endforeach
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-base font-bold">{{ __('Weekly Commit Activity') }} ({{ __('pulse.metrics.window_days', ['days' => $window]) }})</h2>
            <p class="mt-1 text-xs text-slate-500">{{ __('Summary: :weeks active weeks recorded in this window.', ['weeks' => $report['weekly_activity']->count()]) }}</p>
            <div id="pulse-activity-chart" class="mt-4 h-64 w-full" aria-label="Weekly commit activity chart"></div>
        </div>
    </div>

    {{-- TAB: RELEASES --}}
    <div x-show="tab === 'releases'" x-cloak class="mt-6 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="grid flex-1 grid-cols-1 gap-4 sm:grid-cols-3">
                @foreach(['days_since_last_release', 'median_days_between_releases', 'semver_compliance_pct'] as $k)
                    <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                        <p class="text-xs font-medium text-slate-500">{{ $defs[$k]['label'] ?? $k }}</p>
                        <p class="metric-num mt-2 text-2xl font-bold">{{ $val($k) }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $defs[$k]['definition'] ?? '' }}</p>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="flex items-center justify-between">
            <h2 class="text-base font-bold">{{ __('Recent Releases') }}</h2>
            <div class="flex gap-3 text-xs font-semibold">
                <a href="{{ route('repositories.releases', [$repository->owner, $repository->name]) }}" class="text-indigo-600 hover:underline dark:text-indigo-400">Full Release History →</a>
                <a href="{{ route('repositories.releases.rss', [$repository->owner, $repository->name]) }}" class="text-slate-600 hover:underline dark:text-slate-400">RSS Feed</a>
            </div>
        </div>
        <div class="space-y-4">
            @forelse($report['releases'] as $rel)
                <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-sm font-bold">{{ $rel->tag_name }}</span>
                            @if($rel->is_prerelease)
                                <span class="rounded bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800 dark:bg-amber-950 dark:text-amber-300">Pre-release</span>
                            @endif
                            @if($rel->source_type === 'tag')
                                <span class="rounded bg-slate-100 px-2 py-0.5 text-xs text-slate-600 dark:bg-slate-800 dark:text-slate-300">Git Tag</span>
                            @endif
                        </div>
                        <span class="font-mono text-xs text-slate-500">{{ $rel->published_at?->toDateString() ?? 'Unknown' }} · {{ number_format($rel->total_downloads) }} downloads</span>
                    </div>
                    @if($rel->body_html_sanitized)
                        <div class="prose prose-sm mt-3 max-w-none dark:prose-invert">{!! $rel->body_html_sanitized !!}</div>
                    @endif
                </article>
            @empty
                <p class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500 dark:border-slate-800 dark:bg-slate-900">{{ __('No releases or tags synced yet.') }}</p>
            @endforelse
        </div>
    </div>

    {{-- TAB: CONTRIBUTORS --}}
    <div x-show="tab === 'contributors'" x-cloak class="mt-6 space-y-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach(['bus_factor', 'elephant_factor', 'top1_author_share_pct', 'contributor_retention_6m_pct'] as $k)
                <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <p class="text-xs font-medium text-slate-500">{{ $defs[$k]['label'] ?? $k }}</p>
                    <p class="metric-num mt-2 text-2xl font-bold">{{ $val($k) }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $defs[$k]['definition'] ?? '' }}</p>
                </div>
            @endforeach
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-base font-bold">{{ __('Commit Concentration (Last 365 Days)') }}</h2>
            <p class="mt-1 text-xs text-slate-500">{{ __('OpenSource Pulse evaluates project resilience only — never individual contributor quality.') }}</p>
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                    <thead>
                        <tr class="text-left text-xs uppercase text-slate-500">
                            <th class="py-2">Contributor</th>
                            <th class="py-2 text-right">Non-merge commits (365d)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($report['top_contributors'] as $c)
                            <tr>
                                <td class="py-2 font-mono text-xs">{{ $c->is_anonymized ? 'anonymous-contributor' : ($c->login ?? 'unknown') }}</td>
                                <td class="metric-num py-2 text-right font-semibold">{{ number_format((int) $c->commits) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="py-4 text-xs text-slate-500">{{ __('pulse.status.not_enough_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($report['is_maintainer_viewer'])
            <div class="rounded-2xl border border-indigo-200 bg-indigo-50/40 p-6 dark:border-indigo-900 dark:bg-indigo-950/30">
                <h2 class="text-base font-bold text-indigo-950 dark:text-indigo-200">{{ __('Maintainer Private Insights (Traffic & Inactive Key Contributors)') }}</h2>
                <div class="mt-4 grid grid-cols-1 gap-6 md:grid-cols-2">
                    <div>
                        <h3 class="text-xs font-semibold uppercase text-slate-600 dark:text-slate-400">Daily Traffic Snapshots</h3>
                        <p class="mt-1 font-mono text-xs text-slate-600 dark:text-slate-300">
                            {{ $report['traffic_snapshots']->count() }} days recorded · Latest views: {{ number_format((int) ($report['traffic_snapshots']->last()?->views_count ?? 0)) }} · Clones: {{ number_format((int) ($report['traffic_snapshots']->last()?->clones_count ?? 0)) }}
                        </p>
                    </div>
                    <div>
                        <h3 class="text-xs font-semibold uppercase text-slate-600 dark:text-slate-400">Inactive Key Contributors (&gt;90d)</h3>
                        <ul class="mt-1 space-y-1 font-mono text-xs">
                            @forelse($report['inactive_key_contributors'] as $ic)
                                <li>{{ $ic->is_anonymized ? 'anonymous' : $ic->login }} ({{ $ic->non_merge_commits_count }} commits)</li>
                            @empty
                                <li class="text-slate-500">None detected.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- TAB: ISSUES & PRS --}}
    <div x-show="tab === 'issues'" x-cloak class="mt-6">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach(['issue_first_response_median_hours', 'pr_first_review_median_hours', 'pr_time_to_merge_median_hours', 'issue_close_time_median_hours', 'pr_merge_rate_pct', 'stale_open_ratio_pct'] as $k)
                <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                    <p class="text-xs font-medium text-slate-500">{{ $defs[$k]['label'] ?? $k }}</p>
                    <p class="metric-num mt-2 text-2xl font-bold">{{ $val($k) }}</p>
                    @if($p75($k))
                        <p class="metric-num mt-1 text-xs text-indigo-600 dark:text-indigo-400">p75: {{ $p75($k) }}</p>
                    @endif
                    <p class="mt-2 text-xs text-slate-500">{{ $defs[$k]['definition'] ?? '' }}</p>
                </div>
            @endforeach
        </div>
    </div>

    {{-- TAB: HYGIENE --}}
    <div x-show="tab === 'hygiene'" x-cloak class="mt-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-base font-bold">{{ __('Project Hygiene Checklist') }} ({{ $val('hygiene_score') }})</h2>
            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @php($flags = $repository->hygiene_flags ?? [])
                @foreach([
                    'readme' => 'README',
                    'license' => 'OSI License',
                    'ci_workflows' => 'CI Workflows',
                    'contributing' => 'Contributing Guide',
                    'security_policy' => 'Security Policy',
                    'issue_template' => 'Issue Templates',
                    'pr_template' => 'PR Template',
                    'code_of_conduct' => 'Code of Conduct',
                ] as $flagKey => $flagLabel)
                    @php($ok = ! empty($flags[$flagKey]))
                    <div class="flex items-center justify-between rounded-xl border p-4 {{ $ok ? 'border-emerald-200 bg-emerald-50/50 dark:border-emerald-900 dark:bg-emerald-950/30' : 'border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-950/50' }}">
                        <span class="text-sm font-medium">{{ $flagLabel }}</span>
                        <span class="font-mono text-xs font-bold {{ $ok ? 'text-emerald-700 dark:text-emerald-300' : 'text-slate-500' }}">
                            {{ $ok ? '✓ Present' : '✕ Missing' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const snapshots = @json($report['snapshots']->map(fn($s) => ['x' => $s->snapshot_date->toDateString(), 'y' => $s->stars_count])->values());
    if (snapshots.length > 0 && window.renderPulseChart) {
        window.renderPulseChart(document.getElementById('pulse-stars-chart'), {
            chart: { type: 'area', height: 256 },
            series: [{ name: 'Stars', data: snapshots }],
            colors: ['#4f46e5'],
            stroke: { curve: 'smooth', width: 2 },
            xaxis: { type: 'category' },
        });
    }

    const weekly = @json($report['weekly_activity']->map(fn($w) => ['x' => \Illuminate\Support\Carbon::parse($w->week_start_date)->toDateString(), 'y' => (int) $w->total_commits])->values());
    if (weekly.length > 0 && window.renderPulseChart) {
        window.renderPulseChart(document.getElementById('pulse-activity-chart'), {
            chart: { type: 'bar', height: 256 },
            series: [{ name: 'Commits', data: weekly }],
            colors: ['#4f46e5'],
            xaxis: { type: 'category' },
        });
    }
});
</script>
@endpush
