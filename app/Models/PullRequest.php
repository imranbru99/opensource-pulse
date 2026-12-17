<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $repository_id
 * @property int $github_id
 * @property int $number
 * @property int|null $author_contributor_id
 * @property string $state
 * @property bool $is_draft
 * @property bool $is_author_bot
 * @property int $additions
 * @property int $deletions
 * @property int $changed_files
 * @property Carbon $opened_at
 * @property Carbon|null $closed_at
 * @property Carbon|null $merged_at
 * @property Carbon|null $first_human_response_at
 * @property Carbon|null $first_review_at
 * @property Carbon $github_updated_at
 */
class PullRequest extends Model
{
    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'github_id' => 'integer',
            'number' => 'integer',
            'is_draft' => 'boolean',
            'is_author_bot' => 'boolean',
            'additions' => 'integer',
            'deletions' => 'integer',
            'changed_files' => 'integer',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'merged_at' => 'datetime',
            'first_human_response_at' => 'datetime',
            'first_review_at' => 'datetime',
            'github_updated_at' => 'datetime',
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

    /** @return HasMany<Review, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}
