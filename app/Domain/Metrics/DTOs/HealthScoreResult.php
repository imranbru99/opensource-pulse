<?php

declare(strict_types=1);

namespace App\Domain\Metrics\DTOs;

use App\Domain\Metrics\Enums\HealthStatus;

final readonly class HealthScoreResult
{
    /**
     * @param  array<string, mixed>  $explanation
     */
    public function __construct(
        public string $formulaVersion,
        public HealthStatus $status,
        public bool $maintenanceMode,
        public ?float $overallScore,
        public float $dataCoveragePct,
        public ?float $activityScore,
        public ?float $responsivenessScore,
        public ?float $contributorResilienceScore,
        public ?float $releaseReliabilityScore,
        public ?float $hygieneScore,
        public array $explanation,
    ) {}
}
