<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $repository->full_name }} — OpenSource Pulse</title>
    <style>
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: #0f172a; color: #f8fafc; padding: 16px; }
        .card { border: 1px solid #334155; border-radius: 12px; padding: 16px; background: #1e293b; }
        .mono { font-family: ui-monospace, SFMono-Regular, monospace; }
        .score { font-size: 28px; font-weight: 800; color: #34d399; }
        a { color: #818cf8; text-decoration: none; font-size: 12px; }
    </style>
</head>
<body>
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
        <div>
            <div class="mono" style="font-weight:700;font-size:15px;">{{ $repository->full_name }}</div>
            <div style="color:#94a3b8;font-size:12px;margin-top:4px;">★ {{ number_format($repository->stars_count) }} · {{ $repository->language ?? 'OSS' }}</div>
        </div>
        <div class="mono score">{{ $score?->overall_score !== null ? number_format($score->overall_score, 1) : 'N/A' }}</div>
    </div>
    <div style="margin-top:12px;display:flex;justify-content:space-between;align-items:center;">
        <span style="font-size:11px;color:#94a3b8;">{{ $score?->bandLabel() ?? 'Pending' }}</span>
        <a href="{{ route('repositories.show', [$repository->owner, $repository->name]) }}" target="_blank" rel="noopener">View on OpenSource Pulse →</a>
    </div>
</div>
</body>
</html>
