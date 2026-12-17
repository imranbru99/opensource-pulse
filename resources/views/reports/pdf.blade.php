<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $repository->full_name }} — OpenSource Pulse Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #0f172a; }
        h1 { font-size: 20px; margin-bottom: 4px; color: #312e81; }
        h2 { font-size: 14px; margin-top: 18px; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #e2e8f0; padding: 6px 8px; text-align: left; }
        th { background: #f1f5f9; }
        .score-box { background: #eef2ff; border: 1px solid #c7d2fe; padding: 12px; margin: 12px 0; }
    </style>
</head>
<body>
    <h1>{{ $repository->full_name }}</h1>
    <p>{{ $repository->description }}</p>
    <p><strong>Stars:</strong> {{ number_format($repository->stars_count) }} | <strong>Forks:</strong> {{ number_format($repository->forks_count) }} | <strong>Language:</strong> {{ $repository->language ?? 'N/A' }} | <strong>Last synced:</strong> {{ $repository->last_synced_at?->toDateTimeString() ?? 'Pending' }} UTC</p>

    @php($score = $report['score'])
    <div class="score-box">
        <strong>Health Score ({{ $score?->formula_version ?? 'v1.0' }}):</strong>
        {{ $score?->overall_score !== null ? number_format($score->overall_score, 1).' / 100' : 'Not scored' }}
        — {{ $score?->bandLabel() ?? 'Insufficient Data' }}
        @if($score?->maintenance_mode) (Maintenance Mode) @endif
        <br>
        <small>Data coverage: {{ number_format((float) ($score?->data_coverage_pct ?? 0), 1) }}%</small>
    </div>

    <h2>Category Breakdown</h2>
    <table>
        <thead><tr><th>Category</th><th>Score (0–100)</th></tr></thead>
        <tbody>
            <tr><td>Activity</td><td>{{ $score?->activity_score !== null ? number_format($score->activity_score, 1) : 'Not enough data' }}</td></tr>
            <tr><td>Responsiveness</td><td>{{ $score?->responsiveness_score !== null ? number_format($score->responsiveness_score, 1) : 'Not enough data' }}</td></tr>
            <tr><td>Contributor Resilience</td><td>{{ $score?->contributor_resilience_score !== null ? number_format($score->contributor_resilience_score, 1) : 'Not enough data' }}</td></tr>
            <tr><td>Release Reliability</td><td>{{ $score?->release_reliability_score !== null ? number_format($score->release_reliability_score, 1) : 'Not enough data' }}</td></tr>
            <tr><td>Project Hygiene</td><td>{{ $score?->hygiene_score !== null ? number_format($score->hygiene_score, 1) : 'Not enough data' }}</td></tr>
        </tbody>
    </table>

    <h2>Precomputed Metrics (90-Day Window, Bots Excluded)</h2>
    <table>
        <thead><tr><th>Metric</th><th>Value</th><th>Sample Size</th></tr></thead>
        <tbody>
            @foreach($report['metrics'] as $m)
                <tr>
                    <td>{{ $report['definitions'][$m->metric_key]['label'] ?? $m->metric_key }}</td>
                    <td>{{ $m->value !== null ? number_format((float) $m->value, 2) : 'Not enough data' }}</td>
                    <td>{{ $m->sample_size }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
