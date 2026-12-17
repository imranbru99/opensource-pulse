<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $repository_id
 * @property int|null $contributor_id
 * @property string $sha
 * @property Carbon $committed_at
 * @property int|null $additions
 * @property int|null $deletions
 * @property bool $is_merge
 */
class Commit extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'committed_at' => 'datetime',
            'additions' => 'integer',
            'deletions' => 'integer',
            'is_merge' => 'boolean',
        ];
    }

    /** @return BelongsTo<Repository, $this> */
    public function repository(): BelongsTo
    {
        return $this->belongsTo(Repository::class)->withoutGlobalScopes();
    }

    /** @return BelongsTo<Contributor, $this> */
    public function contributor(): BelongsTo
    {
        return $this->belongsTo(Contributor::class);
    }
}
