<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $version
 * @property array<string, int|float> $weights
 * @property array<string, mixed> $thresholds
 * @property bool $is_active
 * @property int|null $created_by_user_id
 * @property string|null $notes
 */
class ScoringFormula extends Model
{
    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'weights' => 'array',
            'thresholds' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public static function active(): self
    {
        return self::query()->where('is_active', true)->latest('id')->first()
            ?? self::query()->firstOrCreate(
                ['version' => 'v1.0'],
                [
                    'weights' => [
                        'activity' => 25,
                        'responsiveness' => 25,
                        'contributor_resilience' => 25,
                        'release_reliability' => 15,
                        'hygiene' => 10,
                    ],
                    'thresholds' => [
                        'min_coverage_pct' => 60.0,
                        'maintenance_weights' => [
                            'activity' => 10,
                            'responsiveness' => 35,
                            'contributor_resilience' => 25,
                            'release_reliability' => 15,
                            'hygiene' => 15,
                        ],
                    ],
                    'is_active' => true,
                    'notes' => 'Default v1.0 specification from docs/scoring.md',
                ]
            );
    }
}
