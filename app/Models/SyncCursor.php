<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $repository_id
 * @property string $resource_type
 * @property string|null $cursor
 * @property string|null $etag
 * @property string|null $last_modified
 * @property Carbon|null $window_since
 * @property Carbon|null $window_until
 * @property Carbon|null $last_item_timestamp
 * @property int $attempt_count
 * @property Carbon|null $updated_at
 */
class SyncCursor extends Model
{
    public const CREATED_AT = null;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'window_since' => 'datetime',
            'window_until' => 'datetime',
            'last_item_timestamp' => 'datetime',
            'attempt_count' => 'integer',
        ];
    }

    /** @return BelongsTo<Repository, $this> */
    public function repository(): BelongsTo
    {
        return $this->belongsTo(Repository::class)->withoutGlobalScopes();
    }
}
