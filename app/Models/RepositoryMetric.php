<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $repository_id
 * @property string $metric_key
 * @property int $window_days
 * @property bool $exclude_bots
 * @property float|null $value
 * @property float|null $value_p75
 * @property int $sample_size
 * @property array<string, mixed>|null $metadata
 * @property Carbon $computed_at
 */
class RepositoryMetric extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'window_days' => 'integer',
            'exclude_bots' => 'boolean',
            'value' => 'float',
            'value_p75' => 'float',
            'sample_size' => 'integer',
            'metadata' => 'array',
            'computed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Repository, $this> */
    public function repository(): BelongsTo
    {
        return $this->belongsTo(Repository::class)->withoutGlobalScopes();
    }
}
