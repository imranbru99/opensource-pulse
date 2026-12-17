<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $repository_id
 * @property string $commentable_type
 * @property int $commentable_id
 * @property int $github_id
 * @property int|null $author_contributor_id
 * @property bool $is_author_bot
 * @property Carbon $commented_at
 */
class CommentMeta extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'comments_meta';

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'github_id' => 'integer',
            'commentable_id' => 'integer',
            'is_author_bot' => 'boolean',
            'commented_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Contributor, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Contributor::class, 'author_contributor_id');
    }
}
