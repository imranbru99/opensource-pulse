<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Repositories\Enums\SyncTier;
use App\Domain\Repositories\Enums\Visibility;
use App\Domain\Repositories\Scopes\PublicRepositoryScope;
use Database\Factories\RepositoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $github_id
 * @property int|null $github_installation_id
 * @property string $owner
 * @property string $name
 * @property string $full_name
 * @property array<int, string>|null $previous_full_names
 * @property string|null $description
 * @property string|null $homepage_url
 * @property string|null $language
 * @property string|null $license_spdx
 * @property string|null $license_name
 * @property array<int, string>|null $topics
 * @property int $stars_count
 * @property int $forks_count
 * @property int $watchers_count
 * @property int $open_issues_count
 * @property int $open_prs_count
 * @property string $default_branch
 * @property bool $is_archived
 * @property bool $is_fork
 * @property Visibility $visibility
 * @property SyncTier $sync_tier
 * @property bool $is_featured
 * @property bool $is_opted_out
 * @property bool $stats_fallback
 * @property array<string, bool>|null $hygiene_flags
 * @property Carbon|null $github_created_at
 * @property Carbon|null $github_pushed_at
 * @property Carbon|null $tracking_started_at
 * @property Carbon|null $last_viewed_at
 * @property Carbon|null $last_synced_at
 * @property Carbon|null $next_sync_at
 */
class Repository extends Model
{
    /** @use HasFactory<RepositoryFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::addGlobalScope(new PublicRepositoryScope);
    }

    /** @return Builder<self> */
    public static function withPrivateAndOptedOut(): Builder
    {
        return static::withoutGlobalScope(PublicRepositoryScope::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'github_id' => 'integer',
            'previous_full_names' => 'array',
            'topics' => 'array',
            'stars_count' => 'integer',
            'forks_count' => 'integer',
            'watchers_count' => 'integer',
            'open_issues_count' => 'integer',
            'open_prs_count' => 'integer',
            'is_archived' => 'boolean',
            'is_fork' => 'boolean',
            'visibility' => Visibility::class,
            'sync_tier' => SyncTier::class,
            'is_featured' => 'boolean',
            'is_opted_out' => 'boolean',
            'stats_fallback' => 'boolean',
            'hygiene_flags' => 'array',
            'github_created_at' => 'datetime',
            'github_pushed_at' => 'datetime',
            'tracking_started_at' => 'datetime',
            'last_viewed_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'next_sync_at' => 'datetime',
        ];
    }

    public function isPrivate(): bool
    {
        return $this->visibility === Visibility::Private;
    }

    /** @return BelongsTo<GitHubInstallation, $this> */
    public function installation(): BelongsTo
    {
        return $this->belongsTo(GitHubInstallation::class, 'github_installation_id');
    }

    /** @return HasMany<RepositoryClaim, $this> */
    public function claims(): HasMany
    {
        return $this->hasMany(RepositoryClaim::class);
    }

    /** @return HasMany<RepositorySnapshot, $this> */
    public function snapshots(): HasMany
    {
        return $this->hasMany(RepositorySnapshot::class);
    }

    /** @return HasMany<RepositoryTrafficSnapshot, $this> */
    public function trafficSnapshots(): HasMany
    {
        return $this->hasMany(RepositoryTrafficSnapshot::class);
    }

    /** @return HasMany<Commit, $this> */
    public function commits(): HasMany
    {
        return $this->hasMany(Commit::class);
    }

    /** @return HasMany<Release, $this> */
    public function releases(): HasMany
    {
        return $this->hasMany(Release::class);
    }

    /** @return HasMany<Issue, $this> */
    public function issues(): HasMany
    {
        return $this->hasMany(Issue::class);
    }

    /** @return HasMany<PullRequest, $this> */
    public function pullRequests(): HasMany
    {
        return $this->hasMany(PullRequest::class);
    }

    /** @return HasMany<RepositoryMetric, $this> */
    public function metrics(): HasMany
    {
        return $this->hasMany(RepositoryMetric::class);
    }

    /** @return HasMany<HealthScore, $this> */
    public function healthScores(): HasMany
    {
        return $this->hasMany(HealthScore::class);
    }

    /** @return HasOne<HealthScore, $this> */
    public function currentHealthScore(): HasOne
    {
        return $this->hasOne(HealthScore::class)
            ->where('is_current', true)
            ->where('window_days', 90)
            ->where('exclude_bots', true);
    }

    /** @return HasMany<ContributorWeeklyStat, $this> */
    public function contributorWeeklyStats(): HasMany
    {
        return $this->hasMany(ContributorWeeklyStat::class);
    }

    /** @return BelongsToMany<Contributor, $this> */
    public function contributors(): BelongsToMany
    {
        return $this->belongsToMany(Contributor::class, 'repository_contributors')
            ->withPivot([
                'first_commit_at',
                'last_commit_at',
                'commits_count',
                'non_merge_commits_count',
                'prs_authored_count',
                'reviews_given_count',
                'issues_opened_count',
                'is_maintainer',
            ])
            ->withTimestamps();
    }

    /** @return HasMany<SyncRun, $this> */
    public function syncRuns(): HasMany
    {
        return $this->hasMany(SyncRun::class);
    }

    /** @return HasMany<SyncCursor, $this> */
    public function syncCursors(): HasMany
    {
        return $this->hasMany(SyncCursor::class);
    }

    /** @return HasMany<AiInsight, $this> */
    public function aiInsights(): HasMany
    {
        return $this->hasMany(AiInsight::class);
    }
}
