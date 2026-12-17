<?php

declare(strict_types=1);

return [
    'app_name' => 'OpenSource Pulse',
    'tagline' => 'Honest, transparent GitHub repository health analytics.',

    'nav' => [
        'explore' => 'Explore',
        'trending' => 'Trending',
        'compare' => 'Compare',
        'scoring' => 'How Scoring Works',
        'docs' => 'Docs',
        'blog' => 'Blog',
        'dashboard' => 'App Panel',
        'admin' => 'Admin',
        'sign_in' => 'Sign in with GitHub',
        'sign_out' => 'Sign out',
        'skip_to_content' => 'Skip to main content',
    ],

    'roles' => [
        'guest' => 'Guest',
        'user' => 'User',
        'maintainer' => 'Maintainer',
        'admin' => 'Admin',
    ],

    'status' => [
        'healthy' => 'Healthy',
        'moderate' => 'Moderate',
        'needs_attention' => 'Needs Attention',
        'maintenance_mode' => 'Maintenance Mode',
        'insufficient_data' => 'Insufficient Data',
        'archived' => 'Archived',
        'not_enough_data' => 'Not enough data',
    ],

    'auth' => [
        'login_title' => 'Sign in to OpenSource Pulse',
        'login_subtitle' => 'Use your GitHub account to track repositories, configure alerts, claim projects you maintain, and manage API tokens.',
        'continue_with_github' => 'Continue with GitHub',
        'scopes_notice' => 'We request minimal scopes (read:user, user:email) by default. Private repository access is strictly opt-in.',
        'oauth_failed' => 'GitHub sign-in could not be completed. Please try again.',
        'token_revoked' => 'Your GitHub token has been revoked and private repository access removed.',
        'account_deleted' => 'Your account and associated data have been deleted.',
    ],

    'metrics' => [
        'last_synced' => 'Last synced :time',
        'never_synced' => 'Not yet synced',
        'tracking_since' => 'Tracking snapshots since :date',
        'data_coverage' => ':pct% data coverage',
        'window_days' => 'Last :days days',
        'bots_excluded' => 'Bots excluded',
        'bots_included' => 'Bots included',
        'sample_size' => 'n = :count',
    ],

    'categories' => [
        'activity' => 'Activity',
        'responsiveness' => 'Responsiveness',
        'contributor_resilience' => 'Contributor Resilience',
        'release_reliability' => 'Release Reliability',
        'hygiene' => 'Project Hygiene',
    ],

    'theme' => [
        'toggle' => 'Toggle color theme',
        'light' => 'Light',
        'dark' => 'Dark',
        'system' => 'System',
    ],

    'footer' => [
        'product' => 'Product',
        'resources' => 'Resources',
        'company' => 'Legal & Governance',
        'features' => 'Features',
        'pricing' => 'Pricing & Self-Host',
        'api_docs' => 'API Docs',
        'self_hosting' => 'Self-Hosting Guide',
        'changelog' => 'Changelog',
        'about' => 'About',
        'contact' => 'Contact',
        'privacy' => 'Privacy Policy',
        'terms' => 'Terms of Service',
        'data_removal' => 'Data Removal / Opt-Out',
        'mit_notice' => 'MIT Licensed · Self-hostable open-source analytics.',
    ],
];
