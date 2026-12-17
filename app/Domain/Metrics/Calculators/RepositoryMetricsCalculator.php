<?php

declare(strict_types=1);

namespace App\Domain\Metrics\Calculators;

use App\Domain\Metrics\Services\HealthScoreCalculator;
use App\Domain\Metrics\Services\PercentileMath;
use App\Models\Commit;
use App\Models\Contributor;
use App\Models\ContributorWeeklyStat;
use App\Models\HealthScore;
use App\Models\Issue;
use App\Models\PullRequest;
use App\Models\Release;
use App\Models\Repository;
use App\Models\RepositoryMetric;
use App\Models\ScoringFormula;
use Illuminate\Support\Carbon;

final class RepositoryMetricsCalculator
{
    public function __construct(
        private readonly HealthScoreCalculator $scorer,
    ) {}

    public function computeAll(Repository $repository, ?ScoringFormula $formula = null): HealthScore
    {
        $formula ??= ScoringFormula::active();
        $anchor = $repository->last_synced_at ?? now();
        $hygieneScore = $this->computeHygieneScore($repository);

        $primaryHealthScore = null;

        /** @var list<int> $windows */
        $windows = config('pulse.scoring.windows', [30, 90, 180, 365]);

        foreach ([true, false] as $excludeBots) {
            foreach ($windows as $windowDays) {
                $computed = $this->computeForWindow($repository, $windowDays, $excludeBots, $anchor, $hygieneScore);

                $nowStr = now()->toDateTimeString();
                $rows = [];
                foreach ($computed['metrics'] as $key => $entry) {
                    $rows[] = [
                        'repository_id' => $repository->id,
                        'metric_key' => $key,
                        'window_days' => $windowDays,
                        'exclude_bots' => $excludeBots,
                        'value' => $entry['value'],
                        'value_p75' => $entry['p75'] ?? null,
                        'sample_size' => $entry['sample_size'],
                        'metadata' => isset($entry['metadata']) ? json_encode($entry['metadata']) : null,
                        'computed_at' => $nowStr,
                    ];
                }

                RepositoryMetric::query()->upsert(
                    $rows,
                    ['repository_id', 'metric_key', 'window_days', 'exclude_bots'],
                    ['value', 'value_p75', 'sample_size', 'metadata', 'computed_at']
                );

                if ($windowDays === 90) {
                    $scoreResult = $this->scorer->calculate($computed['metrics'], $computed['context'], $formula);

                    HealthScore::query()
                        ->where('repository_id', $repository->id)
                        ->where('window_days', $windowDays)
                        ->where('exclude_bots', $excludeBots)
                        ->where('is_current', true)
                        ->update(['is_current' => false]);

                    $savedScore = HealthScore::query()->create([
                        'repository_id' => $repository->id,
                        'formula_version' => $scoreResult->formulaVersion,
                        'window_days' => $windowDays,
                        'exclude_bots' => $excludeBots,
                        'status' => $scoreResult->status,
                        'maintenance_mode' => $scoreResult->maintenanceMode,
                        'overall_score' => $scoreResult->overallScore,
                        'data_coverage_pct' => $scoreResult->dataCoveragePct,
                        'activity_score' => $scoreResult->activityScore,
                        'responsiveness_score' => $scoreResult->responsivenessScore,
                        'contributor_resilience_score' => $scoreResult->contributorResilienceScore,
                        'release_reliability_score' => $scoreResult->releaseReliabilityScore,
                        'hygiene_score' => $scoreResult->hygieneScore,
                        'explanation' => $scoreResult->explanation,
                        'is_current' => true,
                        'computed_at' => now(),
                    ]);

                    if ($excludeBots) {
                        $primaryHealthScore = $savedScore;
                    }
                }
            }
        }

        assert($primaryHealthScore instanceof HealthScore);

        return $primaryHealthScore;
    }

    /**
     * @return array{
     *   metrics: array<string, array{value: float|null, p75?: float|null, sample_size: int, metadata?: array<string, mixed>}>,
     *   context: array{is_archived: bool, repo_age_days: int, has_any_pr: bool, has_any_release: bool, commits_90d: int, unresponded_open_gt_30d: int, days_since_any_maintainer_activity: float|null}
     * }
     */
    private function computeForWindow(
        Repository $repository,
        int $windowDays,
        bool $excludeBots,
        Carbon $anchor,
        float $hygieneScore,
    ): array {
        $since = $anchor->copy()->subDays($windowDays);
        $botIds = $excludeBots
            ? Contributor::query()->where('is_bot', true)->pluck('id')->all()
            : [];

        // --- ACTIVITY ---
        $weeklyQuery = ContributorWeeklyStat::query()
            ->where('repository_id', $repository->id)
            ->where('week_start_date', '>=', $since->copy()->startOfWeek()->startOfDay())
            ->when($excludeBots, fn ($q) => $q->where('is_bot', false));

        $weeklyRows = $weeklyQuery->get(['contributor_id', 'week_start_date', 'commits_count', 'non_merge_commits_count']);
        $totalCommits = (int) $weeklyRows->sum('commits_count');
        $nonMergeCommits = (int) $weeklyRows->sum('non_merge_commits_count');
        $activeWeeks = $weeklyRows->filter(fn (ContributorWeeklyStat $s): bool => $s->non_merge_commits_count > 0)
            ->pluck('week_start_date')
            ->map(fn (Carbon $d): string => $d->toDateString())
            ->unique()
            ->count();
        $totalWeeksInWindow = max(1, (int) ceil($windowDays / 7));
        $activeWeeksRatio = round(min(100.0, ($activeWeeks / $totalWeeksInWindow) * 100.0), 2);
        $uniqueAuthors = $weeklyRows->filter(fn (ContributorWeeklyStat $s): bool => $s->non_merge_commits_count > 0)
            ->pluck('contributor_id')
            ->unique()
            ->count();

        $latestCommit = Commit::query()
            ->where('repository_id', $repository->id)
            ->where('is_merge', false)
            ->when($excludeBots && $botIds !== [], fn ($q) => $q->where(fn ($sub) => $sub->whereNull('contributor_id')->orWhereNotIn('contributor_id', $botIds)))
            ->latest('committed_at')
            ->value('committed_at');

        $daysSinceCommit = $latestCommit !== null
            ? round(max(0.0, Carbon::parse((string) $latestCommit)->diffInHours($anchor) / 24.0), 2)
            : null;

        // --- ISSUES & PRs (RESPONSIVENESS) ---
        $issuesInWindow = Issue::query()
            ->where('repository_id', $repository->id)
            ->where('opened_at', '>=', $since)
            ->when($excludeBots, fn ($q) => $q->where('is_author_bot', false))
            ->get(['opened_at', 'closed_at', 'first_human_response_at', 'state']);

        $issueRespHours = [];
        $issueCloseHours = [];
        foreach ($issuesInWindow as $issue) {
            if ($issue->first_human_response_at !== null && $issue->first_human_response_at->gte($issue->opened_at)) {
                $issueRespHours[] = $issue->opened_at->diffInMinutes($issue->first_human_response_at) / 60.0;
            }
            if ($issue->closed_at !== null && $issue->closed_at->gte($issue->opened_at)) {
                $issueCloseHours[] = $issue->opened_at->diffInMinutes($issue->closed_at) / 60.0;
            }
        }

        $prsInWindow = PullRequest::query()
            ->where('repository_id', $repository->id)
            ->where('opened_at', '>=', $since)
            ->when($excludeBots, fn ($q) => $q->where('is_author_bot', false))
            ->get(['opened_at', 'closed_at', 'merged_at', 'first_human_response_at', 'first_review_at', 'state']);

        $prRespHours = [];
        $prReviewHours = [];
        $prMergeHours = [];
        $prsMerged = 0;
        $prsClosedUnmerged = 0;
        foreach ($prsInWindow as $pr) {
            if ($pr->first_human_response_at !== null && $pr->first_human_response_at->gte($pr->opened_at)) {
                $prRespHours[] = $pr->opened_at->diffInMinutes($pr->first_human_response_at) / 60.0;
            }
            if ($pr->first_review_at !== null && $pr->first_review_at->gte($pr->opened_at)) {
                $prReviewHours[] = $pr->opened_at->diffInMinutes($pr->first_review_at) / 60.0;
            }
            if ($pr->merged_at !== null && $pr->merged_at->gte($pr->opened_at)) {
                $prMergeHours[] = $pr->opened_at->diffInMinutes($pr->merged_at) / 60.0;
                $prsMerged++;
            } elseif ($pr->state === 'closed') {
                $prsClosedUnmerged++;
            }
        }

        $closedPrTotal = $prsMerged + $prsClosedUnmerged;
        $prMergeRate = $closedPrTotal >= 1 ? round(($prsMerged / $closedPrTotal) * 100.0, 2) : null;
        $mergedPrsPerMonth = round($prsMerged / ($windowDays / 30.0), 2);

        $openIssuesTotal = Issue::query()->where('repository_id', $repository->id)->where('state', 'open')->when($excludeBots, fn ($q) => $q->where('is_author_bot', false))->count();
        $openPrsTotal = PullRequest::query()->where('repository_id', $repository->id)->where('state', 'open')->when($excludeBots, fn ($q) => $q->where('is_author_bot', false))->count();
        $totalOpen = $openIssuesTotal + $openPrsTotal;

        $staleCutoff = $anchor->copy()->subDays(90);
        $staleIssues = Issue::query()->where('repository_id', $repository->id)->where('state', 'open')->where('opened_at', '<', $staleCutoff)->where('github_updated_at', '<', $staleCutoff)->when($excludeBots, fn ($q) => $q->where('is_author_bot', false))->count();
        $stalePrs = PullRequest::query()->where('repository_id', $repository->id)->where('state', 'open')->where('opened_at', '<', $staleCutoff)->where('github_updated_at', '<', $staleCutoff)->when($excludeBots, fn ($q) => $q->where('is_author_bot', false))->count();
        $staleCount = $staleIssues + $stalePrs;
        $staleRatio = $totalOpen > 0 ? round(($staleCount / $totalOpen) * 100.0, 2) : null;

        // --- CONTRIBUTOR RESILIENCE (365-day lookback per docs/scoring.md) ---
        $since365 = $anchor->copy()->subDays(365)->startOfWeek()->startOfDay();
        $stats365 = ContributorWeeklyStat::query()
            ->where('repository_id', $repository->id)
            ->where('week_start_date', '>=', $since365)
            ->when($excludeBots, fn ($q) => $q->where('is_bot', false))
            ->get(['contributor_id', 'week_start_date', 'non_merge_commits_count']);

        $byAuthor = [];
        foreach ($stats365 as $row) {
            if ($row->non_merge_commits_count > 0) {
                $byAuthor[$row->contributor_id] = ($byAuthor[$row->contributor_id] ?? 0) + $row->non_merge_commits_count;
            }
        }
        arsort($byAuthor);
        $totalNonMerge365 = array_sum($byAuthor);

        $busFactor = null;
        $top1Share = null;
        $top5Share = null;
        if ($totalNonMerge365 >= 10) {
            $cum = 0;
            $k = 0;
            foreach ($byAuthor as $cnt) {
                $cum += $cnt;
                $k++;
                if ($cum >= ($totalNonMerge365 * 0.5)) {
                    $busFactor = (float) $k;
                    break;
                }
            }
            $countsList = array_values($byAuthor);
            $top1Share = round(($countsList[0] / $totalNonMerge365) * 100.0, 2);
            $top5Share = round((array_sum(array_slice($countsList, 0, 5)) / $totalNonMerge365) * 100.0, 2);
        }

        // Elephant factor (only when >= 50% of active authors declare a company)
        $elephantFactor = null;
        if ($totalNonMerge365 >= 10 && $byAuthor !== []) {
            $companies = Contributor::query()
                ->whereIn('id', array_keys($byAuthor))
                ->pluck('company', 'id');

            $knownCommits = 0;
            $byCompany = [];
            foreach ($byAuthor as $cid => $cnt) {
                $comp = trim((string) ($companies[$cid] ?? ''));
                if ($comp !== '') {
                    $norm = strtolower($comp);
                    $byCompany[$norm] = ($byCompany[$norm] ?? 0) + $cnt;
                    $knownCommits += $cnt;
                }
            }
            if ($knownCommits >= ($totalNonMerge365 * 0.5)) {
                arsort($byCompany);
                $cumOrg = 0;
                $e = 0;
                foreach ($byCompany as $cnt) {
                    $cumOrg += $cnt;
                    $e++;
                    if ($cumOrg >= ($knownCommits * 0.5)) {
                        $elephantFactor = (float) $e;
                        break;
                    }
                }
            }
        }

        // 3m & 6m Retention + New Contributors (180d)
        $m6Cutoff = $anchor->copy()->subDays(180);
        $m3Cutoff = $anchor->copy()->subDays(90);
        $cohortPrev6m = $stats365->filter(fn (ContributorWeeklyStat $s): bool => $s->week_start_date->lt($m6Cutoff) && $s->non_merge_commits_count > 0)->pluck('contributor_id')->unique();
        $cohortCurr6m = $stats365->filter(fn (ContributorWeeklyStat $s): bool => $s->week_start_date->gte($m6Cutoff) && $s->non_merge_commits_count > 0)->pluck('contributor_id')->unique();
        $retained6m = $cohortPrev6m->intersect($cohortCurr6m)->count();
        $retention6m = $cohortPrev6m->count() >= 3 ? round(($retained6m / $cohortPrev6m->count()) * 100.0, 2) : null;

        $cohortPrev3m = $stats365->filter(fn (ContributorWeeklyStat $s): bool => $s->week_start_date->gte($m6Cutoff) && $s->week_start_date->lt($m3Cutoff) && $s->non_merge_commits_count > 0)->pluck('contributor_id')->unique();
        $cohortCurr3m = $stats365->filter(fn (ContributorWeeklyStat $s): bool => $s->week_start_date->gte($m3Cutoff) && $s->non_merge_commits_count > 0)->pluck('contributor_id')->unique();
        $retention3m = $cohortPrev3m->count() >= 3 ? round(($cohortPrev3m->intersect($cohortCurr3m)->count() / $cohortPrev3m->count()) * 100.0, 2) : null;

        $newContributors180d = $cohortCurr6m->diff($cohortPrev6m)->count();
        $returningContributors = $retained6m;

        // --- RELEASES ---
        $allReleases = Release::query()
            ->where('repository_id', $repository->id)
            ->where('is_draft', false)
            ->whereNotNull('published_at')
            ->orderByDesc('published_at')
            ->get(['is_prerelease', 'is_semver', 'semver_major', 'semver_minor', 'semver_patch', 'published_at']);

        $stableReleases = $allReleases->where('is_prerelease', false)->values();
        $effectiveReleases = $stableReleases->isNotEmpty() ? $stableReleases : $allReleases;
        $releases24m = $effectiveReleases->filter(fn (Release $r): bool => $r->published_at !== null && $r->published_at->gte($anchor->copy()->subMonths(24)))->values();
        $releasesInWindow = $effectiveReleases->filter(fn (Release $r): bool => $r->published_at !== null && $r->published_at->gte($since))->values();

        $latestReleaseAt = $effectiveReleases->first()?->published_at;
        $daysSinceRelease = $latestReleaseAt !== null ? round(max(0.0, $latestReleaseAt->diffInHours($anchor) / 24.0), 2) : null;

        $intervalsDays = [];
        for ($i = 0; $i < $releases24m->count() - 1; $i++) {
            $a = $releases24m[$i]->published_at;
            $b = $releases24m[$i + 1]->published_at;
            if ($a !== null && $b !== null) {
                $intervalsDays[] = max(0.1, $b->diffInHours($a) / 24.0);
            }
        }

        $medianReleaseDays = PercentileMath::median($intervalsDays);
        $releaseCadenceCv = count($intervalsDays) >= 2 ? PercentileMath::iqrOverMedian($intervalsDays) : null;
        $semverCount = $releases24m->where('is_semver', true)->count();
        $semverPct = $releases24m->count() >= 2 ? round(($semverCount / $releases24m->count()) * 100.0, 2) : null;
        $prereleaseRatio = $allReleases->count() > 0 ? round(($allReleases->where('is_prerelease', true)->count() / $allReleases->count()) * 100.0, 2) : null;

        $commitsSinceRelease = $latestReleaseAt !== null
            ? Commit::query()->where('repository_id', $repository->id)->where('is_merge', false)->where('committed_at', '>', $latestReleaseAt)->count()
            : null;
        $unreleasedRatio = null;
        if ($commitsSinceRelease !== null && $releases24m->count() >= 2 && $totalNonMerge365 > 0) {
            $avgPerRelease = max(1.0, $totalNonMerge365 / max(1, $releases24m->count()));
            $unreleasedRatio = round($commitsSinceRelease / $avgPerRelease, 2);
        }

        // SemVer mix
        $mix = ['major' => 0, 'minor' => 0, 'patch' => 0, 'non_semver' => 0];
        foreach ($releases24m as $rel) {
            if (! $rel->is_semver) {
                $mix['non_semver']++;
            } elseif (($rel->semver_patch ?? 0) === 0 && ($rel->semver_minor ?? 0) === 0) {
                $mix['major']++;
            } elseif (($rel->semver_patch ?? 0) === 0) {
                $mix['minor']++;
            } else {
                $mix['patch']++;
            }
        }

        // Context for HealthScoreCalculator
        $repoAgeDays = $repository->github_created_at !== null
            ? (int) max(0, $repository->github_created_at->diffInDays($anchor))
            : 365;
        $hasAnyPr = PullRequest::query()->where('repository_id', $repository->id)->exists();
        $unrespondedOpen30d = Issue::query()
            ->where('repository_id', $repository->id)
            ->where('state', 'open')
            ->whereNull('first_human_response_at')
            ->where('opened_at', '<', $anchor->copy()->subDays(30))
            ->count();

        $daysSinceMaintainerActivity = $daysSinceCommit;
        if ($daysSinceRelease !== null && ($daysSinceMaintainerActivity === null || $daysSinceRelease < $daysSinceMaintainerActivity)) {
            $daysSinceMaintainerActivity = $daysSinceRelease;
        }

        return [
            'metrics' => [
                'commits_count' => ['value' => (float) $totalCommits, 'sample_size' => $totalCommits],
                'active_weeks_ratio' => ['value' => $activeWeeksRatio, 'sample_size' => $totalWeeksInWindow],
                'days_since_last_commit' => ['value' => $daysSinceCommit, 'sample_size' => $daysSinceCommit !== null ? 1 : 0],
                'unique_active_authors' => ['value' => (float) $uniqueAuthors, 'sample_size' => $uniqueAuthors],
                'prs_opened' => ['value' => (float) $prsInWindow->count(), 'sample_size' => $prsInWindow->count()],
                'prs_merged' => ['value' => (float) $prsMerged, 'sample_size' => $prsMerged],
                'prs_closed' => ['value' => (float) $prsClosedUnmerged, 'sample_size' => $prsClosedUnmerged],
                'merged_prs_per_month' => ['value' => $hasAnyPr ? $mergedPrsPerMonth : null, 'sample_size' => $prsMerged],
                'issues_opened' => ['value' => (float) $issuesInWindow->count(), 'sample_size' => $issuesInWindow->count()],
                'issues_closed' => ['value' => (float) $issuesInWindow->where('state', 'closed')->count(), 'sample_size' => $issuesInWindow->count()],

                'issue_first_response_median_hours' => ['value' => count($issueRespHours) >= 3 ? PercentileMath::median($issueRespHours) : null, 'p75' => count($issueRespHours) >= 3 ? PercentileMath::p75($issueRespHours) : null, 'sample_size' => count($issueRespHours)],
                'pr_first_response_median_hours' => ['value' => count($prRespHours) >= 3 ? PercentileMath::median($prRespHours) : null, 'p75' => count($prRespHours) >= 3 ? PercentileMath::p75($prRespHours) : null, 'sample_size' => count($prRespHours)],
                'pr_first_review_median_hours' => ['value' => count($prReviewHours) >= 3 ? PercentileMath::median($prReviewHours) : null, 'p75' => count($prReviewHours) >= 3 ? PercentileMath::p75($prReviewHours) : null, 'sample_size' => count($prReviewHours)],
                'pr_time_to_merge_median_hours' => ['value' => count($prMergeHours) >= 3 ? PercentileMath::median($prMergeHours) : null, 'p75' => count($prMergeHours) >= 3 ? PercentileMath::p75($prMergeHours) : null, 'sample_size' => count($prMergeHours)],
                'issue_close_time_median_hours' => ['value' => count($issueCloseHours) >= 3 ? PercentileMath::median($issueCloseHours) : null, 'p75' => count($issueCloseHours) >= 3 ? PercentileMath::p75($issueCloseHours) : null, 'sample_size' => count($issueCloseHours)],
                'pr_merge_rate_pct' => ['value' => $closedPrTotal >= 5 ? $prMergeRate : null, 'sample_size' => $closedPrTotal],
                'stale_open_count' => ['value' => (float) $staleCount, 'sample_size' => $totalOpen],
                'stale_open_ratio_pct' => ['value' => $totalOpen >= 5 ? $staleRatio : null, 'sample_size' => $totalOpen],

                'bus_factor' => ['value' => $busFactor, 'sample_size' => $totalNonMerge365],
                'elephant_factor' => ['value' => $elephantFactor, 'sample_size' => $totalNonMerge365],
                'top1_author_share_pct' => ['value' => $top1Share, 'sample_size' => $totalNonMerge365],
                'top5_author_share_pct' => ['value' => $top5Share, 'sample_size' => $totalNonMerge365],
                'contributor_retention_3m_pct' => ['value' => $retention3m, 'sample_size' => $cohortPrev3m->count()],
                'contributor_retention_6m_pct' => ['value' => $retention6m, 'sample_size' => $cohortPrev6m->count()],
                'new_contributors_180d' => ['value' => (float) $newContributors180d, 'sample_size' => $totalNonMerge365],
                'returning_contributors' => ['value' => (float) $returningContributors, 'sample_size' => $cohortPrev6m->count()],

                'releases_count' => ['value' => (float) $releasesInWindow->count(), 'sample_size' => $releasesInWindow->count(), 'metadata' => ['semver_mix' => $mix]],
                'days_since_last_release' => ['value' => $daysSinceRelease, 'sample_size' => $effectiveReleases->count()],
                'median_days_between_releases' => ['value' => $medianReleaseDays, 'sample_size' => count($intervalsDays)],
                'release_cadence_cv' => ['value' => $releaseCadenceCv, 'sample_size' => $releases24m->count()],
                'prerelease_ratio_pct' => ['value' => $prereleaseRatio, 'sample_size' => $allReleases->count()],
                'semver_compliance_pct' => ['value' => $semverPct, 'sample_size' => $releases24m->count()],
                'commits_since_last_release' => ['value' => $commitsSinceRelease !== null ? (float) $commitsSinceRelease : null, 'sample_size' => $effectiveReleases->count()],
                'unreleased_commits_ratio' => ['value' => $unreleasedRatio, 'sample_size' => $releases24m->count()],

                'hygiene_score' => ['value' => $hygieneScore, 'sample_size' => 8],
            ],
            'context' => [
                'is_archived' => $repository->is_archived,
                'repo_age_days' => $repoAgeDays,
                'has_any_pr' => $hasAnyPr,
                'has_any_release' => $effectiveReleases->isNotEmpty(),
                'commits_90d' => $nonMergeCommits,
                'unresponded_open_gt_30d' => $unrespondedOpen30d,
                'days_since_any_maintainer_activity' => $daysSinceMaintainerActivity,
            ],
        ];
    }

    public function computeHygieneScore(Repository $repository): float
    {
        $flags = $repository->hygiene_flags ?? [];
        $weights = [
            'readme' => 20.0,
            'license' => 20.0,
            'ci_workflows' => 15.0,
            'contributing' => 10.0,
            'security_policy' => 10.0,
            'issue_template' => 10.0,
            'pr_template' => 10.0,
            'code_of_conduct' => 5.0,
        ];

        $score = 0.0;
        foreach ($weights as $flag => $pts) {
            if (! empty($flags[$flag])) {
                $score += $pts;
            }
        }

        return round($score, 2);
    }
}
