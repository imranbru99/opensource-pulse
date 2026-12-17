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
 * @property int $views_count
 * @property int $views_uniques
 * @property int $clones_count
 * @property int $clones_uniques
 */
class RepositoryTrafficSnapshot extends Model
{
    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'snapshot_date' => 'date',
            'views_count' => 'integer',
            'views_uniques' => 'integer',
            'clones_count' => 'integer',
            'clones_uniques' => 'integer',
        ];
    }

    /** @return BelongsTo<Repository, $this> */
    public function repository(): BelongsTo
    {
        return $this->belongsTo(Repository::class)->withoutGlobalScopes();
    }
}
