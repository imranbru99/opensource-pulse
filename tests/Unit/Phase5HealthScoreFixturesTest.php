<?php

declare(strict_types=1);

use App\Domain\Metrics\Enums\HealthStatus;
use App\Domain\Metrics\Services\HealthScoreCalculator;
use App\Domain\Metrics\Services\PercentileMath;
use App\Models\ScoringFormula;

function defaultFormula(): ScoringFormula
{
    $formula = new ScoringFormula;
    $formula->version = 'v1.0';
    $formula->weights = [
        'activity' => 25,
        'responsiveness' => 25,
        'contributor_resilience' => 25,
        'release_reliability' => 15,
        'hygiene' => 10,
    ];
    $formula->thresholds = [
        'min_coverage_pct' => 60.0,
        'maintenance_weights' => [
            'activity' => 10,
            'responsiveness' => 35,
            'contributor_resilience' => 25,
            'release_reliability' => 15,
            'hygiene' => 15,
        ],
    ];

    return $formula;
}

it('computes R-7 median and p75 accurately and resists extreme outliers', function (): void {
    // Outlier 10,000h does not corrupt median (12h) or p75 (24h)
    $samples = [4, 8, 12, 24, 10000];
    expect(PercentileMath::median($samples))->toBe(12.0)
        ->and(PercentileMath::p75($samples))->toBe(24.0)
        ->and(PercentileMath::median([]))->toBeNull();
});

it('matches hand-checked Fixture A (Active Healthy Project = 92.76) from docs/scoring.md', function (): void {
    $calc = new HealthScoreCalculator;
    $result = $calc->calculate(
        metrics: [
            'active_weeks_ratio' => ['value' => 85.0, 'sample_size' => 13],
            'days_since_last_commit' => ['value' => 2.0, 'sample_size' => 1],
            'unique_active_authors' => ['value' => 12.0, 'sample_size' => 12],
            'merged_prs_per_month' => ['value' => 15.0, 'sample_size' => 45],
            'issue_first_response_median_hours' => ['value' => 12.0, 'sample_size' => 20],
            'pr_first_review_median_hours' => ['value' => 18.0, 'sample_size' => 20],
            'pr_time_to_merge_median_hours' => ['value' => 36.0, 'sample_size' => 20],
            'pr_merge_rate_pct' => ['value' => 82.0, 'sample_size' => 25],
            'stale_open_ratio_pct' => ['value' => 10.0, 'sample_size' => 20],
            'bus_factor' => ['value' => 4.0, 'sample_size' => 200],
            'top1_author_share_pct' => ['value' => 30.0, 'sample_size' => 200],
            'contributor_retention_6m_pct' => ['value' => 50.0, 'sample_size' => 10],
            'new_contributors_180d' => ['value' => 10.0, 'sample_size' => 200],
            'days_since_last_release' => ['value' => 20.0, 'sample_size' => 10],
            'release_cadence_cv' => ['value' => 0.35, 'sample_size' => 10],
            'semver_compliance_pct' => ['value' => 100.0, 'sample_size' => 10],
            'unreleased_commits_ratio' => ['value' => 0.5, 'sample_size' => 10],
            'hygiene_score' => ['value' => 100.0, 'sample_size' => 8],
        ],
        context: [
            'is_archived' => false,
            'repo_age_days' => 1000,
            'has_any_pr' => true,
            'has_any_release' => true,
            'commits_90d' => 120,
            'unresponded_open_gt_30d' => 0,
            'days_since_any_maintainer_activity' => 2.0,
        ],
        formula: defaultFormula(),
    );

    expect($result->status)->toBe(HealthStatus::Scored)
        ->and($result->maintenanceMode)->toBeFalse()
        ->and($result->dataCoveragePct)->toBe(100.0)
        ->and($result->activityScore)->toBe(95.49)
        ->and($result->responsivenessScore)->toBe(92.81)
        ->and($result->contributorResilienceScore)->toBe(85.17)
        ->and($result->releaseReliabilityScore)->toBe(95.96)
        ->and($result->hygieneScore)->toBe(100.0)
        ->and($result->overallScore)->toBe(92.76)
        ->and($result->explanation['strongest_factors'])->toHaveCount(3);
});

it('matches hand-checked Fixture B (Maintenance Mode Stable Library = 78.41) from docs/scoring.md', function (): void {
    $calc = new HealthScoreCalculator;
    $result = $calc->calculate(
        metrics: [
            'active_weeks_ratio' => ['value' => 15.0, 'sample_size' => 13],
            'days_since_last_commit' => ['value' => 45.0, 'sample_size' => 1],
            'unique_active_authors' => ['value' => 2.0, 'sample_size' => 2],
            'merged_prs_per_month' => ['value' => 1.0, 'sample_size' => 3],
            'issue_first_response_median_hours' => ['value' => 20.0, 'sample_size' => 6],
            'pr_first_review_median_hours' => ['value' => 24.0, 'sample_size' => 5],
            'pr_time_to_merge_median_hours' => ['value' => 48.0, 'sample_size' => 5],
            'pr_merge_rate_pct' => ['value' => 80.0, 'sample_size' => 6],
            'stale_open_ratio_pct' => ['value' => 5.0, 'sample_size' => 6],
            'bus_factor' => ['value' => 2.0, 'sample_size' => 40],
            'top1_author_share_pct' => ['value' => 55.0, 'sample_size' => 40],
            'contributor_retention_6m_pct' => ['value' => 60.0, 'sample_size' => 4],
            'new_contributors_180d' => ['value' => 1.0, 'sample_size' => 40],
            'days_since_last_release' => ['value' => 180.0, 'sample_size' => 5],
            'release_cadence_cv' => ['value' => 0.5, 'sample_size' => 5],
            'semver_compliance_pct' => ['value' => 100.0, 'sample_size' => 5],
            'unreleased_commits_ratio' => ['value' => 0.4, 'sample_size' => 5],
            'hygiene_score' => ['value' => 85.0, 'sample_size' => 8],
        ],
        context: [
            'is_archived' => false,
            'repo_age_days' => 1460,
            'has_any_pr' => true,
            'has_any_release' => true,
            'commits_90d' => 4,
            'unresponded_open_gt_30d' => 0,
            'days_since_any_maintainer_activity' => 45.0,
        ],
        formula: defaultFormula(),
    );

    expect($result->status)->toBe(HealthStatus::Scored)
        ->and($result->maintenanceMode)->toBeTrue()
        ->and($result->activityScore)->toBe(52.63)
        ->and($result->responsivenessScore)->toBe(89.87)
        ->and($result->contributorResilienceScore)->toBe(61.63)
        ->and($result->releaseReliabilityScore)->toBe(90.2)
        ->and($result->overallScore)->toBe(78.41);
});

it('matches Fixture C (<60% coverage => InsufficientData, no score) and Fixture D (Archived => no score)', function (): void {
    $calc = new HealthScoreCalculator;

    $insufficient = $calc->calculate(
        metrics: [
            'days_since_last_commit' => ['value' => 2.0, 'sample_size' => 1],
            'hygiene_score' => ['value' => 40.0, 'sample_size' => 8],
        ],
        context: [
            'is_archived' => false,
            'repo_age_days' => 10,
            'has_any_pr' => false,
            'has_any_release' => false,
            'commits_90d' => 4,
            'unresponded_open_gt_30d' => 0,
            'days_since_any_maintainer_activity' => 2.0,
        ],
        formula: defaultFormula(),
    );

    expect($insufficient->status)->toBe(HealthStatus::InsufficientData)
        ->and($insufficient->overallScore)->toBeNull()
        ->and($insufficient->dataCoveragePct)->toBe(10.0);

    $archived = $calc->calculate(
        metrics: ['hygiene_score' => ['value' => 80.0, 'sample_size' => 8]],
        context: [
            'is_archived' => true,
            'repo_age_days' => 1000,
            'has_any_pr' => true,
            'has_any_release' => true,
            'commits_90d' => 0,
            'unresponded_open_gt_30d' => 0,
            'days_since_any_maintainer_activity' => 900.0,
        ],
        formula: defaultFormula(),
    );

    expect($archived->status)->toBe(HealthStatus::Archived)
        ->and($archived->overallScore)->toBeNull();
});
