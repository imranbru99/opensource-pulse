<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $repository_id
 * @property int $github_id
 * @property int $number
 * @property int|null $author_contributor_id
 * @property string $state
 * @property string|null $state_reason
 * @property bool $is_author_bot
 * @property array<int, string>|null $labels
 * @property Carbon $opened_at
 * @property Carbon|null $closed_at
 * @property Carbon|null $first_human_response_at
 * @property Carbon $github_updated_at
 */
class Issue extends Model
{
    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'github_id' => 'integer',
            'number' => 'integer',
            'is_author_bot' => 'boolean',
            'labels' => 'array',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'first_human_response_at' => 'datetime',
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
}
