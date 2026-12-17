<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Metrics\Enums\HealthStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $repository_id
 * @property string $formula_version
 * @property int $window_days
 * @property bool $exclude_bots
 * @property HealthStatus $status
 * @property bool $maintenance_mode
 * @property float|null $overall_score
 * @property float $data_coverage_pct
 * @property float|null $activity_score
 * @property float|null $responsiveness_score
 * @property float|null $contributor_resilience_score
 * @property float|null $release_reliability_score
 * @property float|null $hygiene_score
 * @property array<string, mixed> $explanation
 * @property bool $is_current
 * @property Carbon $computed_at
 */
class HealthScore extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'window_days' => 'integer',
            'exclude_bots' => 'boolean',
            'status' => HealthStatus::class,
            'maintenance_mode' => 'boolean',
            'overall_score' => 'float',
            'data_coverage_pct' => 'float',
            'activity_score' => 'float',
            'responsiveness_score' => 'float',
            'contributor_resilience_score' => 'float',
            'release_reliability_score' => 'float',
            'hygiene_score' => 'float',
            'explanation' => 'array',
            'is_current' => 'boolean',
            'computed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Repository, $this> */
    public function repository(): BelongsTo
    {
        return $this->belongsTo(Repository::class)->withoutGlobalScopes();
    }

    public function bandLabel(): string
    {
        if ($this->status === HealthStatus::Archived) {
            return __('pulse.status.archived');
        }

        if ($this->status === HealthStatus::InsufficientData || $this->overall_score === null) {
            return __('pulse.status.insufficient_data');
        }

        return match (true) {
            $this->overall_score >= 75 => __('pulse.status.healthy'),
            $this->overall_score >= 50 => __('pulse.status.moderate'),
            default => __('pulse.status.needs_attention'),
        };
    }

    public function semanticColor(): string
    {
        if ($this->status !== HealthStatus::Scored || $this->overall_score === null) {
            return 'slate';
        }

        return match (true) {
            $this->overall_score >= 75 => 'emerald',
            $this->overall_score >= 50 => 'amber',
            default => 'rose',
        };
    }
}
