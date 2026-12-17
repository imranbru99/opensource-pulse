<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $repository_id
 * @property Carbon $snapshot_date
 * @property int $stars_count
 * @property int $forks_count
 * @property int $watchers_count
 * @property int $open_issues_count
 * @property int $open_prs_count
 * @property float|null $health_score
 */
class RepositorySnapshot extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'snapshot_date' => 'date',
            'stars_count' => 'integer',
            'forks_count' => 'integer',
            'watchers_count' => 'integer',
            'open_issues_count' => 'integer',
            'open_prs_count' => 'integer',
            'health_score' => 'float',
        ];
    }

    /** @return BelongsTo<Repository, $this> */
    public function repository(): BelongsTo
    {
        return $this->belongsTo(Repository::class)->withoutGlobalScopes();
    }
}
