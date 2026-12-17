<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $release_id
 * @property int $github_id
 * @property string $name
 * @property string|null $content_type
 * @property int $size_bytes
 * @property int $download_count
 */
class ReleaseAsset extends Model
{
    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'github_id' => 'integer',
            'size_bytes' => 'integer',
            'download_count' => 'integer',
        ];
    }

    /** @return BelongsTo<Release, $this> */
    public function release(): BelongsTo
    {
        return $this->belongsTo(Release::class);
    }

    /** @return HasMany<AssetDownloadSnapshot, $this> */
    public function snapshots(): HasMany
    {
        return $this->hasMany(AssetDownloadSnapshot::class);
    }
}
