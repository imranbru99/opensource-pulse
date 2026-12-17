<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $release_asset_id
 * @property Carbon $snapshot_date
 * @property int $download_count
 * @property int $daily_delta
 */
class AssetDownloadSnapshot extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'snapshot_date' => 'date',
            'download_count' => 'integer',
            'daily_delta' => 'integer',
        ];
    }

    /** @return BelongsTo<ReleaseAsset, $this> */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(ReleaseAsset::class, 'release_asset_id');
    }
}
