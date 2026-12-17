@props(['score' => null, 'archived' => false])

@php
    $status = $archived ? 'archived' : ($score?->status?->value ?? 'insufficient_data');
    $val = $score?->overall_score;
    $maintenance = (bool) ($score?->maintenance_mode ?? false);

    if ($status === 'archived') {
        $classes = 'border-slate-300 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300';
        $label = __('pulse.status.archived');
        $display = '—';
    } elseif ($status !== 'scored' || $val === null) {
        $classes = 'border-slate-300 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300';
        $label = __('pulse.status.insufficient_data');
        $display = 'N/A';
    } elseif ($val >= 75) {
        $classes = 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300';
        $label = $maintenance ? __('pulse.status.maintenance_mode') : __('pulse.status.healthy');
        $display = number_format($val, 1);
    } elseif ($val >= 50) {
        $classes = 'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-300';
        $label = $maintenance ? __('pulse.status.maintenance_mode') : __('pulse.status.moderate');
        $display = number_format($val, 1);
    } else {
        $classes = 'border-rose-300 bg-rose-50 text-rose-800 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-300';
        $label = __('pulse.status.needs_attention');
        $display = number_format($val, 1);
    }
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold {$classes}"]) }}>
    <span class="metric-num">{{ $display }}</span>
    <span aria-hidden="true">·</span>
    <span>{{ $label }}</span>
</span>
