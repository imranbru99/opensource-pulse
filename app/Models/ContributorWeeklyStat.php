<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $repository_id
 * @property int $contributor_id
 * @property Carbon $week_start_date
 * @property int $commits_count
 * @property int $non_merge_commits_count
 * @property int $additions
 * @property int $deletions
 * @property int $prs_merged_count
 * @property int $reviews_count
 * @property bool $is_bot
 */
class ContributorWeeklyStat extends Model
{
    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'week_start_date' => 'date',
            'commits_count' => 'integer',
            'non_merge_commits_count' => 'integer',
            'additions' => 'integer',
            'deletions' => 'integer',
            'prs_merged_count' => 'integer',
            'reviews_count' => 'integer',
            'is_bot' => 'boolean',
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
