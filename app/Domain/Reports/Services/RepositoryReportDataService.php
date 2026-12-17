<?php

declare(strict_types=1);

namespace App\Domain\Reports\Services;

use App\Models\ContributorWeeklyStat;
use App\Models\HealthScore;
use App\Models\Repository;
use App\Models\RepositoryMetric;
use App\Models\RepositorySnapshot;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Builds precomputed report view-models strictly from materialized tables + Redis cache.
 * Zero raw `commits` table aggregations during web requests.
 */
final class RepositoryReportDataService
{
    /** @return array<string, array{label: string, definition: string, unit: string}> */
    public static function metricDefinitions(): array
    {
        return [
            'commits_count' => ['label' => 'Commits', 'definition' => 'Total commits pushed to the default branch within the selected window.', 'unit' => ''],
            'active_weeks_ratio' => ['label' => 'Active weeks', 'definition' => 'Percentage of ISO weeks in the window with at least one non-merge commit.', 'unit' => '%'],
            'days_since_last_commit' => ['label' => 'Days since last commit', 'definition' => 'Calendar days elapsed between the latest non-merge commit and the last sync.', 'unit' => 'd'],
            'unique_active_authors' => ['label' => 'Unique authors', 'definition' => 'Distinct commit authors with at least one non-merge commit in the window.', 'unit' => ''],
            'merged_prs_per_month' => ['label' => 'Merged PRs / month', 'definition' => 'Pull requests merged per 30-day period in the selected window.', 'unit' => '/mo'],
            'issue_first_response_median_hours' => ['label' => 'Issue first human response (median)', 'definition' => 'Median hours from issue open until the first comment by a non-bot user other than the author.', 'unit' => 'h'],
            'pr_first_review_median_hours' => ['label' => 'PR first review (median)', 'definition' => 'Median hours from PR open until the first human review submission.', 'unit' => 'h'],
            'pr_time_to_merge_median_hours' => ['label' => 'PR time to merge (median)', 'definition' => 'Median hours from PR open to merge.', 'unit' => 'h'],
            'issue_close_time_median_hours' => ['label' => 'Issue close time (median)', 'definition' => 'Median hours from issue open to close.', 'unit' => 'h'],
            'pr_merge_rate_pct' => ['label' => 'PR merge rate', 'definition' => 'Percentage of closed PRs that were merged rather than closed unmerged.', 'unit' => '%'],
            'stale_open_ratio_pct' => ['label' => 'Stale open items (>90d)', 'definition' => 'Percentage of open issues and PRs older than 90 days with no updates in 90 days.', 'unit' => '%'],
            'bus_factor' => ['label' => 'Bus factor', 'definition' => 'Smallest number of authors accounting for at least 50% of non-merge commits in the last 365 days.', 'unit' => ''],
            'elephant_factor' => ['label' => 'Elephant factor', 'definition' => 'Smallest number of distinct organizations covering at least 50% of commits (when >=50% declare an org).', 'unit' => ''],
            'top1_author_share_pct' => ['label' => 'Top-1 contributor share', 'definition' => 'Percentage of non-merge commits authored by the single most active contributor.', 'unit' => '%'],
            'top5_author_share_pct' => ['label' => 'Top-5 contributor share', 'definition' => 'Percentage of non-merge commits authored by the top 5 contributors.', 'unit' => '%'],
            'contributor_retention_3m_pct' => ['label' => '3-month retention', 'definition' => 'Percentage of contributors active 3–6 months ago who remained active in the last 3 months.', 'unit' => '%'],
            'contributor_retention_6m_pct' => ['label' => '6-month retention', 'definition' => 'Percentage of contributors active 6–12 months ago who remained active in the last 6 months.', 'unit' => '%'],
            'days_since_last_release' => ['label' => 'Days since last release', 'definition' => 'Calendar days since the latest published stable release or git tag.', 'unit' => 'd'],
            'median_days_between_releases' => ['label' => 'Median release interval', 'definition' => 'Median days between consecutive stable releases over the last 24 months.', 'unit' => 'd'],
            'semver_compliance_pct' => ['label' => 'SemVer compliance', 'definition' => 'Percentage of recent releases matching semantic versioning (MAJOR.MINOR.PATCH).', 'unit' => '%'],
            'hygiene_score' => ['label' => 'Hygiene score', 'definition' => 'Checklist score across README, license, CI workflows, contributing guide, security policy, templates, and CoC.', 'unit' => '/100'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getReportData(Repository $repository, int $windowDays = 90, bool $excludeBots = true, ?User $viewer = null): array
    {
        if (! in_array($windowDays, [30, 90, 180, 365], true)) {
            $windowDays = 90;
        }

        $builder = function () use ($repository, $windowDays, $excludeBots): array {
            $metrics = RepositoryMetric::query()
                ->where('repository_id', $repository->id)
                ->where('window_days', $windowDays)
                ->where('exclude_bots', $excludeBots)
                ->get()
                ->keyBy('metric_key');

            $score = HealthScore::query()
                ->where('repository_id', $repository->id)
                ->where('window_days', 90)
                ->where('exclude_bots', $excludeBots)
                ->where('is_current', true)
                ->first();

            $scoreHistory = HealthScore::query()
                ->where('repository_id', $repository->id)
                ->where('window_days', 90)
                ->where('exclude_bots', $excludeBots)
                ->orderBy('computed_at')
                ->limit(30)
                ->get(['overall_score', 'computed_at', 'formula_version']);

            $snapshots = RepositorySnapshot::query()
                ->where('repository_id', $repository->id)
                ->orderBy('snapshot_date')
                ->limit(180)
                ->get(['snapshot_date', 'stars_count', 'forks_count', 'watchers_count', 'health_score']);

            $weeklySince = ($repository->last_synced_at ?? now())->copy()->subDays($windowDays)->startOfWeek()->startOfDay();
            $weeklyActivity = ContributorWeeklyStat::query()
                ->where('repository_id', $repository->id)
                ->where('week_start_date', '>=', $weeklySince)
                ->when($excludeBots, fn ($q) => $q->where('is_bot', false))
                ->selectRaw('week_start_date, SUM(commits_count) as total_commits, COUNT(DISTINCT contributor_id) as active_authors')
                ->groupBy('week_start_date')
                ->orderBy('week_start_date')
                ->get();

            $topContributors = ContributorWeeklyStat::query()
                ->where('contributor_weekly_stats.repository_id', $repository->id)
                ->where('week_start_date', '>=', ($repository->last_synced_at ?? now())->copy()->subDays(365)->startOfWeek()->startOfDay())
                ->when($excludeBots, fn ($q) => $q->where('contributor_weekly_stats.is_bot', false))
                ->join('contributors', 'contributors.id', '=', 'contributor_weekly_stats.contributor_id')
                ->selectRaw('contributors.id, contributors.login, contributors.avatar_url, contributors.is_anonymized, SUM(contributor_weekly_stats.non_merge_commits_count) as commits')
                ->groupBy('contributors.id', 'contributors.login', 'contributors.avatar_url', 'contributors.is_anonymized')
                ->orderByDesc('commits')
                ->limit(10)
                ->get();

            $releases = $repository->releases()
                ->where('is_draft', false)
                ->with('assets')
                ->orderByDesc('published_at')
                ->limit(25)
                ->get();

            $aiInsight = config('pulse.ai.enabled')
                ? $repository->aiInsights()->where('window_days', $windowDays)->latest('generated_at')->first()
                : null;

            return [
                'metrics' => $metrics,
                'score' => $score,
                'score_history' => $scoreHistory,
                'snapshots' => $snapshots,
                'weekly_activity' => $weeklyActivity,
                'top_contributors' => $topContributors,
                'releases' => $releases,
                'ai_insight' => $aiInsight,
                'definitions' => self::metricDefinitions(),
            ];
        };

        // Never cache private repository data in shared public cache
        if ($repository->isPrivate()) {
            $data = $builder();
        } else {
            $ts = $repository->last_synced_at !== null ? $repository->last_synced_at->timestamp : 0;
            $cacheKey = "repo:report:{$repository->id}:{$windowDays}:".($excludeBots ? '1' : '0').":{$ts}";
            /** @var array<string, mixed> $data */
            $data = Cache::remember($cacheKey, 3600, $builder);
        }

        // Maintainer-only private insights (computed on-demand for authorized verified maintainers only)
        $isMaintainerViewer = $viewer !== null && ($viewer->isAdmin() || $repository->claims()->where('user_id', $viewer->id)->whereNull('revoked_at')->exists());
        $data['is_maintainer_viewer'] = $isMaintainerViewer;
        $data['traffic_snapshots'] = $isMaintainerViewer
            ? $repository->trafficSnapshots()->orderBy('snapshot_date')->limit(90)->get()
            : collect();
        $data['inactive_key_contributors'] = $isMaintainerViewer
            ? DB::table('repository_contributors')
                ->join('contributors', 'contributors.id', '=', 'repository_contributors.contributor_id')
                ->where('repository_contributors.repository_id', $repository->id)
                ->where('contributors.is_bot', false)
                ->where('repository_contributors.non_merge_commits_count', '>=', 5)
                ->where('repository_contributors.last_commit_at', '<', now()->subDays(90))
                ->orderByDesc('repository_contributors.non_merge_commits_count')
                ->limit(10)
                ->get(['contributors.login', 'contributors.is_anonymized', 'repository_contributors.non_merge_commits_count', 'repository_contributors.last_commit_at'])
            : collect();

        return $data;
    }
}
