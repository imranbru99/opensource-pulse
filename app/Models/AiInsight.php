<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $repository_id
 * @property int $window_days
 * @property string $provider
 * @property string $model
 * @property string $input_hash
 * @property string $summary_markdown
 * @property string $summary_html_sanitized
 * @property int $tokens_used
 * @property float $estimated_cost_usd
 * @property Carbon $generated_at
 */
class AiInsight extends Model
{
    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'window_days' => 'integer',
            'tokens_used' => 'integer',
            'estimated_cost_usd' => 'float',
            'generated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Repository, $this> */
    public function repository(): BelongsTo
    {
        return $this->belongsTo(Repository::class)->withoutGlobalScopes();
    }
}
