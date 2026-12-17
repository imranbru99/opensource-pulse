<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ReleaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $repository_id
 * @property int|null $github_id
 * @property string $tag_name
 * @property string|null $name
 * @property string $source_type
 * @property bool $is_semver
 * @property int|null $semver_major
 * @property int|null $semver_minor
 * @property int|null $semver_patch
 * @property string|null $semver_prerelease
 * @property bool $is_prerelease
 * @property bool $is_draft
 * @property Carbon|null $published_at
 * @property string|null $body_markdown
 * @property string|null $body_html_sanitized
 * @property int|null $author_contributor_id
 * @property int $total_downloads
 */
class Release extends Model
{
    /** @use HasFactory<ReleaseFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'github_id' => 'integer',
            'is_semver' => 'boolean',
            'semver_major' => 'integer',
            'semver_minor' => 'integer',
            'semver_patch' => 'integer',
            'is_prerelease' => 'boolean',
            'is_draft' => 'boolean',
            'published_at' => 'datetime',
            'total_downloads' => 'integer',
        ];
    }

    /** @return BelongsTo<Repository, $this> */
    public function repository(): BelongsTo
    {
        return $this->belongsTo(Repository::class)->withoutGlobalScopes();
    }

    /** @return BelongsTo<Contributor, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Contributor::class, 'author_contributor_id');
    }

    /** @return HasMany<ReleaseAsset, $this> */
    public function assets(): HasMany
    {
        return $this->hasMany(ReleaseAsset::class);
    }
}
