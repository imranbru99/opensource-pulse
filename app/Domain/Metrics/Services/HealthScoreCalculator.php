<?php

declare(strict_types=1);

namespace App\Domain\Metrics\Services;

use App\Domain\Metrics\DTOs\HealthScoreResult;
use App\Domain\Metrics\Enums\HealthStatus;
use App\Models\ScoringFormula;

/**
 * Pure, deterministic Health Score calculator implementing docs/scoring.md v1.0.
 */
final class HealthScoreCalculator
{
    private const float MIN_CATEGORY_INTERNAL_WEIGHT = 40.0;

    /**
     * @param  array<string, array{value: float|null, sample_size: int}>  $metrics
     * @param  array{
     *   is_archived: bool,
     *   repo_age_days: int,
     *   has_any_pr: bool,
     *   has_any_release: bool,
     *   commits_90d: int,
     *   unresponded_open_gt_30d: int,
     *   days_since_any_maintainer_activity: float|null
     * }  $context
     */
    public function calculate(array $metrics, array $context, ?ScoringFormula $formula = null): HealthScoreResult
    {
        $formula ??= ScoringFormula::active();

        if ($context['is_archived']) {
            return new HealthScoreResult(
                formulaVersion: $formula->version,
                status: HealthStatus::Archived,
                maintenanceMode: false,
                overallScore: null,
                dataCoveragePct: 0.0,
                activityScore: null,
                responsivenessScore: null,
                contributorResilienceScore: null,
                releaseReliabilityScore: null,
                hygieneScore: $metrics['hygiene_score']['value'] ?? null,
                explanation: [
                    'reason' => 'Repository is archived on GitHub and is not scored.',
                    'strongest_factors' => [],
                    'weakest_factors' => [],
                ],
            );
        }

        $hygieneVal = $metrics['hygiene_score']['value'] ?? null;
        $hygieneScore = $hygieneVal !== null ? round(max(0.0, min(100.0, $hygieneVal)), 2) : null;

        // Detect Maintenance Mode before weighting
        $maintenanceMode = $this->detectMaintenanceMode($metrics, $context, $hygieneScore);

        /** @var array<string, float> $baseWeights */
        $baseWeights = $maintenanceMode
            ? [
                'activity' => (float) ($formula->thresholds['maintenance_weights']['activity'] ?? 10),
                'responsiveness' => (float) ($formula->thresholds['maintenance_weights']['responsiveness'] ?? 35),
                'contributor_resilience' => (float) ($formula->thresholds['maintenance_weights']['contributor_resilience'] ?? 25),
                'release_reliability' => (float) ($formula->thresholds['maintenance_weights']['release_reliability'] ?? 15),
                'hygiene' => (float) ($formula->thresholds['maintenance_weights']['hygiene'] ?? 15),
            ]
            : [
                'activity' => (float) ($formula->weights['activity'] ?? 25),
                'responsiveness' => (float) ($formula->weights['responsiveness'] ?? 25),
                'contributor_resilience' => (float) ($formula->weights['contributor_resilience'] ?? 25),
                'release_reliability' => (float) ($formula->weights['release_reliability'] ?? 15),
                'hygiene' => (float) ($formula->weights['hygiene'] ?? 10),
            ];

        $allFactors = [];

        // 1. Activity
        $hasMetric = static fn (string $k, int $minSample = 0): bool => isset($metrics[$k])
            && $metrics[$k]['value'] !== null
            && $metrics[$k]['sample_size'] >= $minSample;

        $activityEval = $this->evaluateCategory('activity', [
            [
                'key' => 'active_weeks_ratio',
                'label' => 'Active commit weeks',
                'weight' => 35.0,
                'eligible' => $context['repo_age_days'] >= 28 && $hasMetric('active_weeks_ratio'),
                'anchors' => [[0, 0], [15, 35], [40, 65], [70, 85], [90, 100]],
            ],
            [
                'key' => 'days_since_last_commit',
                'label' => 'Recency of last commit',
                'weight' => 35.0,
                'eligible' => $hasMetric('days_since_last_commit', 1),
                'anchors' => [[0, 100], [7, 95], [30, 80], [90, 50], [180, 20], [365, 0]],
            ],
            [
                'key' => 'unique_active_authors',
                'label' => 'Unique active authors',
                'weight' => 15.0,
                'eligible' => $context['repo_age_days'] >= 28 && $hasMetric('unique_active_authors'),
                'anchors' => [[0, 0], [1, 35], [2, 55], [5, 75], [10, 90], [20, 100]],
            ],
            [
                'key' => 'merged_prs_per_month',
                'label' => 'Merged PR throughput',
                'weight' => 15.0,
                'eligible' => $context['has_any_pr'] && $hasMetric('merged_prs_per_month'),
                'anchors' => [[0, 0], [1, 45], [4, 70], [12, 88], [30, 100]],
            ],
        ], $metrics, $baseWeights['activity'], $allFactors);

        // 2. Responsiveness
        $respEval = $this->evaluateCategory('responsiveness', [
            [
                'key' => 'issue_first_response_median_hours',
                'label' => 'Issue first human response time',
                'weight' => 30.0,
                'eligible' => $hasMetric('issue_first_response_median_hours', 3),
                'anchors' => [[4, 100], [24, 88], [72, 68], [168, 45], [336, 20], [720, 0]],
            ],
            [
                'key' => 'pr_first_review_median_hours',
                'label' => 'PR first review turnaround',
                'weight' => 25.0,
                'eligible' => $hasMetric('pr_first_review_median_hours', 3),
                'anchors' => [[4, 100], [24, 88], [72, 65], [168, 40], [336, 15], [720, 0]],
            ],
            [
                'key' => 'pr_time_to_merge_median_hours',
                'label' => 'PR time to merge',
                'weight' => 20.0,
                'eligible' => $hasMetric('pr_time_to_merge_median_hours', 3),
                'anchors' => [[12, 100], [48, 85], [168, 65], [336, 40], [720, 15], [1440, 0]],
            ],
            [
                'key' => 'pr_merge_rate_pct',
                'label' => 'PR merge rate',
                'weight' => 15.0,
                'eligible' => $hasMetric('pr_merge_rate_pct', 5),
                'anchors' => [[20, 10], [45, 45], [65, 75], [80, 95], [95, 100]],
            ],
            [
                'key' => 'stale_open_ratio_pct',
                'label' => 'Stale open items ratio (>90d)',
                'weight' => 10.0,
                'eligible' => $hasMetric('stale_open_ratio_pct', 5),
                'anchors' => [[0, 100], [15, 85], [35, 65], [60, 35], [85, 10], [100, 0]],
            ],
        ], $metrics, $baseWeights['responsiveness'], $allFactors);

        // 3. Contributor Resilience
        $resilienceEval = $this->evaluateCategory('contributor_resilience', [
            [
                'key' => 'bus_factor',
                'label' => 'Bus factor (50% commit share)',
                'weight' => 40.0,
                'eligible' => $hasMetric('bus_factor', 10),
                'anchors' => [[1, 20], [2, 50], [3, 72], [5, 88], [8, 100]],
            ],
            [
                'key' => 'top1_author_share_pct',
                'label' => 'Top-1 contributor concentration',
                'weight' => 25.0,
                'eligible' => $hasMetric('top1_author_share_pct', 10),
                'anchors' => [[15, 100], [25, 95], [40, 82], [60, 60], [80, 35], [100, 15]],
            ],
            [
                'key' => 'contributor_retention_6m_pct',
                'label' => '6-month contributor retention',
                'weight' => 20.0,
                'eligible' => $hasMetric('contributor_retention_6m_pct', 3),
                'anchors' => [[0, 10], [15, 40], [35, 70], [55, 90], [75, 100]],
            ],
            [
                'key' => 'new_contributors_180d',
                'label' => 'New contributors (180d)',
                'weight' => 15.0,
                'eligible' => $context['repo_age_days'] >= 90 && $hasMetric('new_contributors_180d', 10),
                'anchors' => [[0, 15], [1, 45], [3, 70], [8, 88], [20, 100]],
            ],
        ], $metrics, $baseWeights['contributor_resilience'], $allFactors);

        // 4. Release Reliability
        $releaseRecencyAnchors = $maintenanceMode
            ? [[0, 100], [90, 95], [180, 85], [365, 70], [730, 40], [1095, 10]]
            : [[0, 100], [30, 95], [90, 80], [180, 55], [365, 25], [730, 0]];

        $releaseEval = $this->evaluateCategory('release_reliability', [
            [
                'key' => 'days_since_last_release',
                'label' => 'Time since latest release',
                'weight' => 35.0,
                'eligible' => $hasMetric('days_since_last_release', 1),
                'anchors' => $releaseRecencyAnchors,
            ],
            [
                'key' => 'release_cadence_cv',
                'label' => 'Release cadence consistency',
                'weight' => 25.0,
                'eligible' => $hasMetric('release_cadence_cv', 3),
                'anchors' => [[0.2, 100], [0.5, 85], [1.0, 60], [1.5, 35], [2.5, 10]],
            ],
            [
                'key' => 'semver_compliance_pct',
                'label' => 'SemVer tagging compliance',
                'weight' => 20.0,
                'eligible' => $hasMetric('semver_compliance_pct', 2),
                'anchors' => [[0, 20], [50, 60], [85, 90], [100, 100]],
            ],
            [
                'key' => 'unreleased_commits_ratio',
                'label' => 'Unreleased commit backlog',
                'weight' => 20.0,
                'eligible' => $hasMetric('unreleased_commits_ratio', 2),
                'anchors' => [[0.0, 100], [1.0, 90], [2.0, 65], [4.0, 30], [8.0, 0]],
            ],
        ], $metrics, $baseWeights['release_reliability'], $allFactors);

        // 5. Hygiene
        $hygieneCoverage = $hygieneScore !== null ? $baseWeights['hygiene'] : 0.0;
        if ($hygieneScore !== null) {
            $allFactors[] = [
                'category' => 'hygiene',
                'key' => 'hygiene_score',
                'label' => 'Project hygiene checklist',
                'raw_value' => $hygieneScore,
                'score' => $hygieneScore,
                'effective_weight' => $baseWeights['hygiene'],
                'sample_size' => 8,
            ];
        }

        // Data coverage % across all 5 categories
        $coveragePct = round(
            ($activityEval['score'] !== null ? $baseWeights['activity'] * ($activityEval['present_internal_weight'] / 100.0) : 0.0)
            + ($respEval['score'] !== null ? $baseWeights['responsiveness'] * ($respEval['present_internal_weight'] / 100.0) : 0.0)
            + ($resilienceEval['score'] !== null ? $baseWeights['contributor_resilience'] * ($resilienceEval['present_internal_weight'] / 100.0) : 0.0)
            + ($releaseEval['score'] !== null ? $baseWeights['release_reliability'] * ($releaseEval['present_internal_weight'] / 100.0) : 0.0)
            + $hygieneCoverage,
            2
        );

        $minCoverage = (float) ($formula->thresholds['min_coverage_pct'] ?? config('pulse.scoring.min_coverage_pct', 60.0));

        if ($coveragePct < $minCoverage) {
            return new HealthScoreResult(
                formulaVersion: $formula->version,
                status: HealthStatus::InsufficientData,
                maintenanceMode: $maintenanceMode,
                overallScore: null,
                dataCoveragePct: $coveragePct,
                activityScore: $activityEval['score'],
                responsivenessScore: $respEval['score'],
                contributorResilienceScore: $resilienceEval['score'],
                releaseReliabilityScore: $releaseEval['score'],
                hygieneScore: $hygieneScore,
                explanation: [
                    'reason' => "Data coverage ({$coveragePct}%) is below the {$minCoverage}% minimum required to score.",
                    'weights' => $baseWeights,
                    'strongest_factors' => [],
                    'weakest_factors' => [],
                    'factors' => $allFactors,
                ],
            );
        }

        $categoryPairs = [
            ['score' => $activityEval['score'], 'weight' => $baseWeights['activity']],
            ['score' => $respEval['score'], 'weight' => $baseWeights['responsiveness']],
            ['score' => $resilienceEval['score'], 'weight' => $baseWeights['contributor_resilience']],
            ['score' => $releaseEval['score'], 'weight' => $baseWeights['release_reliability']],
            ['score' => $hygieneScore, 'weight' => $baseWeights['hygiene']],
        ];

        $weightedSum = 0.0;
        $weightTotal = 0.0;
        foreach ($categoryPairs as $pair) {
            if ($pair['score'] !== null) {
                $weightedSum += $pair['score'] * $pair['weight'];
                $weightTotal += $pair['weight'];
            }
        }

        $overall = $weightTotal > 0 ? round($weightedSum / $weightTotal, 2) : null;

        // Top 3 strongest & weakest factors
        $strongest = array_values(array_filter($allFactors, static fn (array $f): bool => $f['score'] >= 60.0));
        usort($strongest, static fn (array $a, array $b): int => ($b['score'] <=> $a['score']) ?: ($b['effective_weight'] <=> $a['effective_weight']));
        $strongest = array_slice($strongest, 0, 3);

        $weakest = array_values(array_filter($allFactors, static fn (array $f): bool => $f['score'] < 75.0));
        usort($weakest, static fn (array $a, array $b): int => ($a['score'] <=> $b['score']) ?: ($b['effective_weight'] <=> $a['effective_weight']));
        $weakest = array_slice($weakest, 0, 3);

        return new HealthScoreResult(
            formulaVersion: $formula->version,
            status: HealthStatus::Scored,
            maintenanceMode: $maintenanceMode,
            overallScore: $overall,
            dataCoveragePct: $coveragePct,
            activityScore: $activityEval['score'],
            responsivenessScore: $respEval['score'],
            contributorResilienceScore: $resilienceEval['score'],
            releaseReliabilityScore: $releaseEval['score'],
            hygieneScore: $hygieneScore,
            explanation: [
                'weights' => $baseWeights,
                'maintenance_mode_rationale' => $maintenanceMode
                    ? 'Mature library with low commit churn, strong hygiene, and responsive maintainers.'
                    : null,
                'strongest_factors' => $strongest,
                'weakest_factors' => $weakest,
                'factors' => $allFactors,
            ],
        );
    }

    /**
     * @param  list<array{key: string, label: string, weight: float, eligible: bool, anchors: list<array{0: float|int, 1: float|int}>}>  $definitions
     * @param  array<string, array{value: float|null, sample_size: int}>  $metrics
     * @param  list<array<string, mixed>>  $allFactors
     * @return array{score: float|null, present_internal_weight: float}
     */
    private function evaluateCategory(
        string $category,
        array $definitions,
        array $metrics,
        float $categoryWeight,
        array &$allFactors,
    ): array {
        $presentWeight = 0.0;
        $weightedScore = 0.0;
        $localFactors = [];

        foreach ($definitions as $def) {
            if (! $def['eligible']) {
                continue;
            }
            $raw = $metrics[$def['key']]['value'] ?? null;
            if ($raw === null) {
                continue;
            }

            $normalized = PercentileMath::piecewiseNormalize($raw, $def['anchors']);
            $presentWeight += $def['weight'];
            $weightedScore += $normalized * $def['weight'];

            $localFactors[] = [
                'category' => $category,
                'key' => $def['key'],
                'label' => $def['label'],
                'raw_value' => $raw,
                'score' => $normalized,
                'internal_weight' => $def['weight'],
                'sample_size' => $metrics[$def['key']]['sample_size'] ?? 0,
            ];
        }

        if ($presentWeight < self::MIN_CATEGORY_INTERNAL_WEIGHT) {
            return ['score' => null, 'present_internal_weight' => 0.0];
        }

        foreach ($localFactors as $factor) {
            $factor['effective_weight'] = round($categoryWeight * ($factor['internal_weight'] / $presentWeight), 2);
            $allFactors[] = $factor;
        }

        return [
            'score' => round($weightedScore / $presentWeight, 2),
            'present_internal_weight' => $presentWeight,
        ];
    }

    /**
     * @param  array<string, array{value: float|null, sample_size: int}>  $metrics
     * @param  array{
     *   is_archived: bool,
     *   repo_age_days: int,
     *   has_any_pr: bool,
     *   has_any_release: bool,
     *   commits_90d: int,
     *   unresponded_open_gt_30d: int,
     *   days_since_any_maintainer_activity: float|null
     * }  $context
     */
    private function detectMaintenanceMode(array $metrics, array $context, ?float $hygieneScore): bool
    {
        if ($context['repo_age_days'] < 365 || ! $context['has_any_release']) {
            return false;
        }

        $activeWeeks = $metrics['active_weeks_ratio']['value'] ?? null;
        $lowChurn = $context['commits_90d'] <= 10 || ($activeWeeks !== null && $activeWeeks <= 20.0);
        if (! $lowChurn) {
            return false;
        }

        if ($hygieneScore === null || $hygieneScore < 70.0) {
            return false;
        }

        $issueResp = $metrics['issue_first_response_median_hours']['value'] ?? null;
        $prRev = $metrics['pr_first_review_median_hours']['value'] ?? null;
        $responsive = ($issueResp !== null && $issueResp <= 168.0)
            || ($prRev !== null && $prRev <= 168.0)
            || $context['unresponded_open_gt_30d'] === 0;

        if (! $responsive) {
            return false;
        }

        $daysSinceActivity = $context['days_since_any_maintainer_activity'];

        return $daysSinceActivity !== null && $daysSinceActivity <= 180.0;
    }
}
