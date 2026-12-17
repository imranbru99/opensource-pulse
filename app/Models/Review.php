<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $repository_id
 * @property int $pull_request_id
 * @property int $github_id
 * @property int|null $author_contributor_id
 * @property string $state
 * @property bool $is_author_bot
 * @property Carbon $submitted_at
 */
class Review extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'github_id' => 'integer',
            'is_author_bot' => 'boolean',
            'submitted_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<PullRequest, $this> */
    public function pullRequest(): BelongsTo
    {
        return $this->belongsTo(PullRequest::class);
    }

    /** @return BelongsTo<Contributor, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Contributor::class, 'author_contributor_id');
    }
}
