<?php

declare(strict_types=1);

return [
    'github' => [
        'api_url' => env('GITHUB_API_URL', 'https://api.github.com'),
        'graphql_url' => env('GITHUB_GRAPHQL_URL', 'https://api.github.com/graphql'),
        'api_version' => env('GITHUB_API_VERSION', '2026-03-10'),
        'user_agent' => env('GITHUB_USER_AGENT', 'OpenSourcePulse/1.0'),
        'app_id' => env('GITHUB_APP_ID'),
        'app_private_key' => env('GITHUB_APP_PRIVATE_KEY'),
        'webhook_secret' => env('GITHUB_WEBHOOK_SECRET'),
        'rate_limit_safety_floor_pct' => (int) env('GITHUB_RATE_LIMIT_SAFETY_FLOOR_PCT', 5),
        'rate_limit_min_remaining' => (int) env('GITHUB_RATE_LIMIT_MIN_REMAINING', 100),
    ],

    'sync' => [
        'backfill_months' => (int) env('PULSE_BACKFILL_MONTHS', 24),
        'hot_interval_hours' => (int) env('PULSE_SYNC_HOT_HOURS', 6),
        'warm_interval_hours' => (int) env('PULSE_SYNC_WARM_HOURS', 24),
        'cold_interval_hours' => (int) env('PULSE_SYNC_COLD_HOURS', 168),
        'warm_view_window_days' => (int) env('PULSE_WARM_VIEW_DAYS', 30),
        'manual_cooldown_user_minutes' => (int) env('PULSE_RESYNC_COOLDOWN_USER_MIN', 15),
        'manual_cooldown_maintainer_minutes' => (int) env('PULSE_RESYNC_COOLDOWN_MAINTAINER_MIN', 5),
        'stats_202_max_attempts' => 5,
    ],

    'scoring' => [
        'default_window_days' => 90,
        'windows' => [30, 90, 180, 365],
        'min_coverage_pct' => 60.0,
        'known_bots' => [
            'dependabot',
            'dependabot-preview',
            'renovate-bot',
            'renovate',
            'snyk-bot',
            'codecov-io',
            'codecov',
            'greenkeeperio-bot',
            'mergify',
            'pre-commit-ci',
            'allcontributors',
            'github-actions',
            'imgbot',
            'stale',
        ],
    ],

    'ai' => [
        'enabled' => (bool) env('PULSE_AI_ENABLED', false),
        'provider' => env('PULSE_AI_PROVIDER', 'null'), // null, openai, gemini
        'monthly_budget_usd' => (float) env('PULSE_AI_MONTHLY_BUDGET_USD', 10.0),
        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
            'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        ],
        'gemini' => [
            'api_key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
            'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        ],
    ],

    'seo' => [
        'min_repos_for_taxonomy_index' => (int) env('PULSE_MIN_TAXONOMY_INDEX', 5),
    ],
];
