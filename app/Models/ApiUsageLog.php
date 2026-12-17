<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $token_source
 * @property string $token_identifier
 * @property string $api_type
 * @property string $endpoint
 * @property int $http_status
 * @property int $cost
 * @property int|null $remaining
 * @property int $duration_ms
 * @property int|null $repository_id
 * @property Carbon|null $created_at
 */
class ApiUsageLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'http_status' => 'integer',
            'cost' => 'integer',
            'remaining' => 'integer',
            'duration_ms' => 'integer',
        ];
    }

    /** @return BelongsTo<Repository, $this> */
    public function repository(): BelongsTo
    {
        return $this->belongsTo(Repository::class)->withoutGlobalScopes();
    }
}
