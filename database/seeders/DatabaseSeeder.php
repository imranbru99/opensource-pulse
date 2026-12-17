<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Alerts\Enums\AlertRuleType;
use App\Domain\Metrics\Enums\HealthStatus;
use App\Domain\Releases\Services\MarkdownSanitizer;
use App\Domain\Repositories\Enums\SyncTier;
use App\Domain\Repositories\Enums\Visibility;
use App\Enums\UserRole;
use App\Models\AlertRule;
use App\Models\Collection;
use App\Models\Commit;
use App\Models\Contributor;
use App\Models\ContributorWeeklyStat;
use App\Models\GitHubAccount;
use App\Models\HealthScore;
use App\Models\Issue;
use App\Models\Page;
use App\Models\Post;
use App\Models\PullRequest;
use App\Models\Release;
use App\Models\ReleaseAsset;
use App\Models\Repository;
use App\Models\RepositoryClaim;
use App\Models\RepositoryMetric;
use App\Models\RepositorySnapshot;
use App\Models\RepositoryTrafficSnapshot;
use App\Models\Review;
use App\Models\ScoringFormula;
use App\Models\User;
use App\Models\Watchlist;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $sanitizer = app(MarkdownSanitizer::class);

        // 1. Default Scoring Formula v1.0
        $formula = ScoringFormula::active();

        // 2. Demo Users
        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@opensourcepulse.local'],
            [
                'name' => 'Pulse Admin',
                'role' => UserRole::Admin,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $maintainer = User::query()->firstOrCreate(
            ['email' => 'maintainer@opensourcepulse.local'],
            [
                'name' => 'Elena Maintainer',
                'role' => UserRole::Maintainer,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        GitHubAccount::query()->firstOrCreate(
            ['github_user_id' => 900001],
            [
                'user_id' => $maintainer->id,
                'login' => 'elena-oss',
                'scopes' => ['read:user', 'user:email'],
            ]
        );

        $user = User::query()->firstOrCreate(
            ['email' => 'demo@opensourcepulse.local'],
            [
                'name' => 'Demo Developer',
                'role' => UserRole::User,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        // 3. Demo Contributors (shared across seeded repos)
        $contributors = collect([
            ['github_id' => 1001, 'login' => 'elena-oss', 'display_name' => 'Elena Rostova', 'company' => 'PulseLabs', 'is_bot' => false],
            ['github_id' => 1002, 'login' => 'marcus-dev', 'display_name' => 'Marcus Chen', 'company' => 'CloudForge', 'is_bot' => false],
            ['github_id' => 1003, 'login' => 'priya-core', 'display_name' => 'Priya Nair', 'company' => 'PulseLabs', 'is_bot' => false],
            ['github_id' => 1004, 'login' => 'lukas-sys', 'display_name' => 'Lukas Weber', 'company' => 'NordicTech', 'is_bot' => false],
            ['github_id' => 1005, 'login' => 'sofia-ui', 'display_name' => 'Sofia Alvarez', 'company' => 'DesignGrid', 'is_bot' => false],
            ['github_id' => 1006, 'login' => 'dependabot[bot]', 'display_name' => 'Dependabot', 'company' => null, 'is_bot' => true],
        ])->map(fn (array $data): Contributor => Contributor::query()->firstOrCreate(
            ['github_id' => $data['github_id']],
            $data + ['avatar_url' => "https://avatars.githubusercontent.com/u/{$data['github_id']}"]
        ));

        // 4. Demo Repositories covering all product states
        $repoDefs = [
            [
                'github_id' => 500001,
                'owner' => 'pulse-org',
                'name' => 'beacon-framework',
                'description' => 'High-throughput typed web framework with predictable SemVer releases and fast maintainer triage.',
                'language' => 'PHP',
                'license_spdx' => 'MIT',
                'license_name' => 'MIT License',
                'topics' => ['php', 'framework', 'laravel', 'developer-tools'],
                'stars_count' => 18420,
                'forks_count' => 2310,
                'watchers_count' => 640,
                'open_issues_count' => 28,
                'open_prs_count' => 9,
                'is_featured' => true,
                'sync_tier' => SyncTier::Hot,
                'score' => 91.4,
                'status' => HealthStatus::Scored,
                'maintenance_mode' => false,
                'scores' => [94.0, 91.5, 86.2, 92.8, 100.0],
                'delta_stars' => 420,
            ],
            [
                'github_id' => 500002,
                'owner' => 'pulse-org',
                'name' => 'tiny-crypto-stable',
                'description' => 'Feature-complete, audited pure-Rust AEAD cipher library in intentional maintenance mode.',
                'language' => 'Rust',
                'license_spdx' => 'Apache-2.0',
                'license_name' => 'Apache License 2.0',
                'topics' => ['rust', 'cryptography', 'security'],
                'stars_count' => 9240,
                'forks_count' => 610,
                'watchers_count' => 290,
                'open_issues_count' => 4,
                'open_prs_count' => 1,
                'is_featured' => true,
                'sync_tier' => SyncTier::Hot,
                'score' => 79.8,
                'status' => HealthStatus::Scored,
                'maintenance_mode' => true,
                'scores' => [51.0, 90.2, 68.5, 88.0, 90.0],
                'delta_stars' => 185,
            ],
            [
                'github_id' => 500003,
                'owner' => 'acme-oss',
                'name' => 'stream-queue-ts',
                'description' => 'Zero-dependency TypeScript stream processor with moderate bus factor and growing PR backlog.',
                'language' => 'TypeScript',
                'license_spdx' => 'MIT',
                'license_name' => 'MIT License',
                'topics' => ['typescript', 'queues', 'nodejs'],
                'stars_count' => 5410,
                'forks_count' => 480,
                'watchers_count' => 140,
                'open_issues_count' => 96,
                'open_prs_count' => 24,
                'is_featured' => true,
                'sync_tier' => SyncTier::Warm,
                'score' => 58.6,
                'status' => HealthStatus::Scored,
                'maintenance_mode' => false,
                'scores' => [66.0, 48.0, 42.5, 74.0, 75.0],
                'delta_stars' => 295,
            ],
            [
                'github_id' => 500004,
                'owner' => 'legacy-labs',
                'name' => 'old-xml-bridge',
                'description' => 'Archived XML RPC bridge retained for historical reference only.',
                'language' => 'Python',
                'license_spdx' => 'BSD-3-Clause',
                'license_name' => 'BSD 3-Clause License',
                'topics' => ['python', 'xml'],
                'stars_count' => 1290,
                'forks_count' => 210,
                'watchers_count' => 45,
                'open_issues_count' => 38,
                'open_prs_count' => 5,
                'is_archived' => true,
                'is_featured' => false,
                'sync_tier' => SyncTier::Cold,
                'score' => null,
                'status' => HealthStatus::Archived,
                'maintenance_mode' => false,
                'scores' => [null, null, null, null, 70.0],
                'delta_stars' => -4,
            ],
            [
                'github_id' => 500005,
                'owner' => 'fresh-start',
                'name' => 'alpha-cli',
                'description' => 'Brand new Go CLI tool with too few signals to compute a reliable health score yet.',
                'language' => 'Go',
                'license_spdx' => 'MIT',
                'license_name' => 'MIT License',
                'topics' => ['go', 'cli'],
                'stars_count' => 42,
                'forks_count' => 3,
                'watchers_count' => 5,
                'open_issues_count' => 1,
                'open_prs_count' => 0,
                'is_featured' => false,
                'sync_tier' => SyncTier::Warm,
                'score' => null,
                'status' => HealthStatus::InsufficientData,
                'maintenance_mode' => false,
                'scores' => [null, null, null, null, 40.0],
                'delta_stars' => 18,
            ],
        ];

        $seededRepos = [];
        foreach ($repoDefs as $idx => $def) {
            $repo = Repository::withPrivateAndOptedOut()->firstOrCreate(
                ['github_id' => $def['github_id']],
                [
                    'owner' => $def['owner'],
                    'name' => $def['name'],
                    'full_name' => "{$def['owner']}/{$def['name']}",
                    'description' => $def['description'],
                    'language' => $def['language'],
                    'license_spdx' => $def['license_spdx'],
                    'license_name' => $def['license_name'],
                    'topics' => $def['topics'],
                    'stars_count' => $def['stars_count'],
                    'forks_count' => $def['forks_count'],
                    'watchers_count' => $def['watchers_count'],
                    'open_issues_count' => $def['open_issues_count'],
                    'open_prs_count' => $def['open_prs_count'],
                    'default_branch' => 'main',
                    'is_archived' => $def['is_archived'] ?? false,
                    'is_fork' => false,
                    'visibility' => Visibility::Public,
                    'sync_tier' => $def['sync_tier'],
                    'is_featured' => $def['is_featured'],
                    'hygiene_flags' => [
                        'readme' => true,
                        'license' => true,
                        'contributing' => $idx < 3,
                        'code_of_conduct' => $idx < 2,
                        'security_policy' => $idx < 3,
                        'issue_template' => $idx < 3,
                        'pr_template' => $idx < 2,
                        'ci_workflows' => $idx < 4,
                    ],
                    'github_created_at' => $idx === 4 ? now()->subDays(12) : now()->subYears(3),
                    'github_pushed_at' => $idx === 3 ? now()->subYears(2) : now()->subDays(1 + $idx * 3),
                    'tracking_started_at' => now()->subDays(30),
                    'last_viewed_at' => now()->subHour(),
                    'last_synced_at' => now()->subMinutes(20),
                    'next_sync_at' => now()->addHours(6),
                ]
            );
            $seededRepos[] = $repo;

            // 14 daily snapshots for star/score trends and /trending movers
            for ($d = 14; $d >= 0; $d--) {
                $date = now()->subDays($d)->startOfDay();
                $starStep = (int) round(($def['delta_stars'] / 14) * (14 - $d));
                RepositorySnapshot::query()->updateOrCreate(
                    ['repository_id' => $repo->id, 'snapshot_date' => $date],
                    [
                        'stars_count' => max(0, $def['stars_count'] - $def['delta_stars'] + $starStep),
                        'forks_count' => max(0, $def['forks_count'] - (int) round($d * 2)),
                        'watchers_count' => $def['watchers_count'],
                        'open_issues_count' => $def['open_issues_count'],
                        'open_prs_count' => $def['open_prs_count'],
                        'health_score' => $def['score'] !== null ? round($def['score'] - ($d * 0.15), 2) : null,
                    ]
                );
            }

            // Health Score record
            HealthScore::query()->updateOrCreate(
                [
                    'repository_id' => $repo->id,
                    'window_days' => 90,
                    'exclude_bots' => true,
                    'is_current' => true,
                ],
                [
                    'formula_version' => $formula->version,
                    'status' => $def['status'],
                    'maintenance_mode' => $def['maintenance_mode'],
                    'overall_score' => $def['score'],
                    'data_coverage_pct' => $def['status'] === HealthStatus::InsufficientData ? 10.0 : 100.0,
                    'activity_score' => $def['scores'][0],
                    'responsiveness_score' => $def['scores'][1],
                    'contributor_resilience_score' => $def['scores'][2],
                    'release_reliability_score' => $def['scores'][3],
                    'hygiene_score' => $def['scores'][4],
                    'explanation' => [
                        'weights' => $def['maintenance_mode']
                            ? ['activity' => 10, 'responsiveness' => 35, 'contributor_resilience' => 25, 'release_reliability' => 15, 'hygiene' => 15]
                            : $formula->weights,
                        'strongest_factors' => $def['score'] !== null ? [
                            ['key' => 'hygiene', 'label' => 'Project hygiene checklist', 'score' => $def['scores'][4]],
                            ['key' => 'issue_first_response_median_hours', 'label' => 'Fast first human response', 'score' => $def['scores'][1]],
                            ['key' => 'semver_compliance_pct', 'label' => 'SemVer release discipline', 'score' => $def['scores'][3]],
                        ] : [],
                        'weakest_factors' => $def['score'] !== null ? [
                            ['key' => 'bus_factor', 'label' => 'Contributor bus factor', 'score' => $def['scores'][2]],
                        ] : [],
                    ],
                    'computed_at' => now()->subMinutes(15),
                ]
            );

            // Seed precomputed metrics for windows 30, 90, 180, 365
            foreach ([30, 90, 180, 365] as $window) {
                $scale = $window / 90;
                $metrics = [
                    'commits_count' => [round(48 * $scale * ($idx === 1 ? 0.15 : 1)), null, 48],
                    'active_weeks_ratio' => [$idx === 1 ? 18.0 : ($idx === 0 ? 92.3 : 61.5), null, (int) round($window / 7)],
                    'days_since_last_commit' => [$idx === 3 ? 720.0 : (1.0 + $idx * 4), null, 1],
                    'unique_active_authors' => [$idx === 0 ? 11.0 : ($idx === 1 ? 2.0 : 4.0), null, 11],
                    'issue_first_response_median_hours' => [$idx === 0 ? 8.5 : ($idx === 1 ? 16.0 : 96.0), $idx === 0 ? 22.0 : 180.0, 24],
                    'pr_first_review_median_hours' => [$idx === 0 ? 11.0 : 48.0, $idx === 0 ? 28.0 : 120.0, 18],
                    'pr_time_to_merge_median_hours' => [$idx === 0 ? 26.0 : 112.0, $idx === 0 ? 64.0 : 240.0, 15],
                    'pr_merge_rate_pct' => [$idx === 0 ? 86.0 : 62.0, null, 20],
                    'stale_open_ratio_pct' => [$idx === 0 ? 8.0 : 44.0, null, 28],
                    'bus_factor' => [$idx === 0 ? 4.0 : ($idx === 1 ? 2.0 : 1.0), null, 120],
                    'top1_author_share_pct' => [$idx === 0 ? 28.0 : ($idx === 1 ? 56.0 : 78.0), null, 120],
                    'contributor_retention_6m_pct' => [$idx === 0 ? 58.0 : 35.0, null, 10],
                    'days_since_last_release' => [$idx === 0 ? 14.0 : ($idx === 1 ? 145.0 : 62.0), null, 6],
                    'releases_count' => [max(1, (int) round(6 * $scale)), null, 6],
                    'median_days_between_releases' => [$idx === 0 ? 18.0 : 90.0, null, 6],
                    'semver_compliance_pct' => [100.0, null, 6],
                    'hygiene_score' => [$def['scores'][4], null, 8],
                ];

                foreach ($metrics as $key => [$val, $p75, $sample]) {
                    if ($idx === 4 && ! in_array($key, ['days_since_last_commit', 'hygiene_score'], true)) {
                        $val = null;
                        $p75 = null;
                        $sample = 0;
                    }
                    RepositoryMetric::query()->updateOrCreate(
                        [
                            'repository_id' => $repo->id,
                            'metric_key' => $key,
                            'window_days' => $window,
                            'exclude_bots' => true,
                        ],
                        [
                            'value' => $val,
                            'value_p75' => $p75,
                            'sample_size' => $sample,
                            'computed_at' => now()->subMinutes(15),
                        ]
                    );
                }
            }

            // Seed detailed commits, releases, issues, PRs, weekly stats for primary repo
            if ($idx === 0) {
                $humans = $contributors->where('is_bot', false)->values();
                for ($w = 12; $w >= 0; $w--) {
                    $weekDate = now()->subWeeks($w)->startOfWeek()->startOfDay();
                    foreach ($humans as $cIdx => $contrib) {
                        $cCount = max(1, 5 - $cIdx);
                        ContributorWeeklyStat::query()->updateOrCreate(
                            [
                                'repository_id' => $repo->id,
                                'contributor_id' => $contrib->id,
                                'week_start_date' => $weekDate,
                            ],
                            [
                                'commits_count' => $cCount,
                                'non_merge_commits_count' => $cCount,
                                'additions' => $cCount * 85,
                                'deletions' => $cCount * 32,
                                'prs_merged_count' => 1,
                                'reviews_count' => 2,
                                'is_bot' => false,
                            ]
                        );
                    }
                }

                for ($i = 0; $i < 25; $i++) {
                    $contrib = $humans[$i % $humans->count()];
                    Commit::query()->firstOrCreate(
                        ['repository_id' => $repo->id, 'sha' => hash('sha1', "seed-commit-{$repo->id}-{$i}")],
                        [
                            'contributor_id' => $contrib->id,
                            'committed_at' => now()->subDays($i * 3),
                            'additions' => 45 + ($i * 7),
                            'deletions' => 15 + ($i * 3),
                            'is_merge' => false,
                        ]
                    );
                }

                foreach (['v2.4.0', 'v2.3.1', 'v2.3.0', 'v2.2.0', 'v2.1.0', 'v2.0.0'] as $rIdx => $tag) {
                    preg_match('/^v(\d+)\.(\d+)\.(\d+)$/', $tag, $m);
                    $md = "## Release {$tag}\n\n- Improved query planner throughput\n- Hardened rate-limit backoff";
                    $release = Release::query()->firstOrCreate(
                        ['repository_id' => $repo->id, 'tag_name' => $tag],
                        [
                            'github_id' => 880000 + $rIdx,
                            'name' => "Beacon {$tag}",
                            'source_type' => 'release',
                            'is_semver' => true,
                            'semver_major' => (int) ($m[1] ?? 2),
                            'semver_minor' => (int) ($m[2] ?? 0),
                            'semver_patch' => (int) ($m[3] ?? 0),
                            'is_prerelease' => false,
                            'is_draft' => false,
                            'published_at' => now()->subDays(14 + ($rIdx * 21)),
                            'body_markdown' => $md,
                            'body_html_sanitized' => $sanitizer->toSafeHtml($md),
                            'author_contributor_id' => $humans[0]->id,
                            'total_downloads' => 12500 - ($rIdx * 1200),
                        ]
                    );

                    ReleaseAsset::query()->firstOrCreate(
                        ['github_id' => 990000 + $rIdx],
                        [
                            'release_id' => $release->id,
                            'name' => "beacon-{$tag}-linux-x64.tar.gz",
                            'content_type' => 'application/gzip',
                            'size_bytes' => 4_250_000,
                            'download_count' => 12500 - ($rIdx * 1200),
                        ]
                    );
                }

                for ($k = 1; $k <= 10; $k++) {
                    $opened = now()->subDays($k * 6);
                    Issue::query()->firstOrCreate(
                        ['repository_id' => $repo->id, 'number' => $k],
                        [
                            'github_id' => 770000 + $k,
                            'author_contributor_id' => $humans[$k % $humans->count()]->id,
                            'state' => $k <= 7 ? 'closed' : 'open',
                            'opened_at' => $opened,
                            'closed_at' => $k <= 7 ? $opened->copy()->addHours(36) : null,
                            'first_human_response_at' => $opened->copy()->addHours(6),
                            'github_updated_at' => $opened->copy()->addHours(36),
                        ]
                    );

                    $pr = PullRequest::query()->firstOrCreate(
                        ['repository_id' => $repo->id, 'number' => 100 + $k],
                        [
                            'github_id' => 780000 + $k,
                            'author_contributor_id' => $humans[$k % $humans->count()]->id,
                            'state' => $k <= 8 ? 'merged' : 'open',
                            'additions' => 120,
                            'deletions' => 40,
                            'changed_files' => 5,
                            'opened_at' => $opened,
                            'closed_at' => $k <= 8 ? $opened->copy()->addHours(24) : null,
                            'merged_at' => $k <= 8 ? $opened->copy()->addHours(24) : null,
                            'first_human_response_at' => $opened->copy()->addHours(8),
                            'first_review_at' => $opened->copy()->addHours(10),
                            'github_updated_at' => $opened->copy()->addHours(24),
                        ]
                    );

                    Review::query()->firstOrCreate(
                        ['repository_id' => $repo->id, 'github_id' => 790000 + $k],
                        [
                            'pull_request_id' => $pr->id,
                            'author_contributor_id' => $humans[0]->id,
                            'state' => 'APPROVED',
                            'submitted_at' => $opened->copy()->addHours(10),
                        ]
                    );
                }

                // Maintainer claim + traffic snapshots
                RepositoryClaim::query()->firstOrCreate(
                    ['repository_id' => $repo->id, 'user_id' => $maintainer->id],
                    [
                        'permission_level' => 'admin',
                        'verified_at' => now()->subDays(20),
                        'last_verified_at' => now()->subHour(),
                    ]
                );

                for ($t = 13; $t >= 0; $t--) {
                    RepositoryTrafficSnapshot::query()->updateOrCreate(
                        ['repository_id' => $repo->id, 'snapshot_date' => now()->subDays($t)->startOfDay()],
                        [
                            'views_count' => 850 + ($t * 15),
                            'views_uniques' => 310 + ($t * 5),
                            'clones_count' => 140 + ($t * 4),
                            'clones_uniques' => 62 + $t,
                        ]
                    );
                }
            }
        }

        // 5. Demo Watchlist, Public Collection & Alert Rule
        $watchlist = Watchlist::query()->firstOrCreate(['user_id' => $user->id, 'name' => 'Core Dependencies']);
        $watchlist->repositories()->syncWithoutDetaching([$seededRepos[0]->id, $seededRepos[1]->id]);

        $collection = Collection::query()->firstOrCreate(
            ['slug' => 'production-ready-oss'],
            [
                'user_id' => $maintainer->id,
                'name' => 'Production-Ready Open Source',
                'description' => 'Curated repositories with transparent release cycles and strong maintainer responsiveness.',
                'tags' => ['php', 'rust', 'production'],
                'is_public' => true,
            ]
        );
        $collection->repositories()->syncWithoutDetaching([
            $seededRepos[0]->id => ['sort_order' => 1],
            $seededRepos[1]->id => ['sort_order' => 2],
            $seededRepos[2]->id => ['sort_order' => 3],
        ]);

        AlertRule::query()->firstOrCreate(
            ['user_id' => $user->id, 'repository_id' => $seededRepos[0]->id, 'rule_type' => AlertRuleType::NewRelease],
            [
                'threshold' => ['include_prereleases' => false],
                'channels' => ['email', 'in_app'],
                'is_active' => true,
            ]
        );

        // 6. CMS Pages & Blog/Changelog Posts
        $pages = [
            ['slug' => 'features', 'title' => 'Features', 'meta_description' => 'Explore OpenSource Pulse features for evaluating GitHub project health.', 'body_markdown' => "## Built for Engineers Evaluating Dependencies\n\n- **Transparent Health Score (0–100):** Versioned formulas with explicit coverage %.\n- **Release Reliability:** SemVer mix, cadence variance, download trends, RSS feeds.\n- **Contributor Resilience:** Bus factor, retention cohorts, maintenance mode recognition.\n- **Self-Hostable MIT License:** Run on Docker Compose or any nginx + PHP 8.4 VPS."],
            ['slug' => 'pricing', 'title' => 'Pricing & Self-Hosting', 'meta_description' => 'OpenSource Pulse is 100% MIT-licensed and free to self-host.', 'body_markdown' => "## Free & Open Source (MIT)\n\nOpenSource Pulse is self-hostable under the MIT License with zero paywalled core features. Deploy with Docker Compose in minutes."],
            ['slug' => 'about', 'title' => 'About OpenSource Pulse', 'meta_description' => 'Why we built transparent, honest GitHub repository analytics.', 'body_markdown' => "## Our Mission\n\nOpen-source sustainability deserves honest metrics — medians instead of distorted averages, maintenance-mode fairness for stable libraries, and zero scoring of individual people."],
            ['slug' => 'privacy', 'title' => 'Privacy Policy', 'meta_description' => 'How OpenSource Pulse protects user and contributor privacy.', 'body_markdown' => "## Privacy First\n\n- We **never** store or display git commit email addresses.\n- OAuth tokens are encrypted at rest and never lent across users.\n- Private repository data is strictly isolated and purged when access is revoked.\n- Contributors and maintainers may request anonymization or repository removal via `/data-removal`."],
            ['slug' => 'terms', 'title' => 'Terms of Service', 'meta_description' => 'Terms governing the use of OpenSource Pulse.', 'body_markdown' => "## Terms\n\nOpenSource Pulse provides repository analytics strictly for informational evaluation in compliance with GitHub's API Terms of Service."],
        ];

        foreach ($pages as $p) {
            Page::query()->firstOrCreate(
                ['slug' => $p['slug']],
                $p + [
                    'body_html_sanitized' => $sanitizer->toSafeHtml($p['body_markdown']),
                    'is_published' => true,
                    'published_at' => now()->subDays(10),
                    'updated_by_user_id' => $admin->id,
                ]
            );
        }

        $posts = [
            [
                'type' => 'blog',
                'slug' => 'why-medians-beat-averages-in-oss-analytics',
                'title' => 'Why Medians Beat Averages in Open-Source Maintainer Analytics',
                'excerpt' => 'A single 2-year-old zombie issue can ruin an average response time. Here is why we report p50 and p75 everywhere.',
                'body_markdown' => 'Arithmetic averages fail on heavy-tailed issue queues. By computing **median (p50)** and **p75** across 30/90/180/365-day windows, OpenSource Pulse reflects what a real contributor actually experiences.',
            ],
            [
                'type' => 'changelog',
                'slug' => 'v1-0-initial-release',
                'title' => 'v1.0 — Public Release of OpenSource Pulse',
                'excerpt' => 'Introducing formula v1.0 health scoring, maintenance mode detection, SVG badges, and REST API v1.',
                'body_markdown' => "### Highlights\n\n- Full GitHub GraphQL + REST `2026-03-10` sync engine\n- Transparent 0–100 Health Score with maintenance mode fairness\n- Public reports, side-by-side comparisons, alerts, PDF reports, and `/api/v1`",
            ],
        ];

        foreach ($posts as $post) {
            Post::query()->firstOrCreate(
                ['slug' => $post['slug']],
                $post + [
                    'meta_description' => $post['excerpt'],
                    'body_html_sanitized' => $sanitizer->toSafeHtml($post['body_markdown']),
                    'author_user_id' => $admin->id,
                    'is_published' => true,
                    'published_at' => now()->subDays(5),
                ]
            );
        }
    }
}
