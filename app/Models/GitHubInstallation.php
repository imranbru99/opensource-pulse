<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $installation_id
 * @property int $account_github_id
 * @property string $account_login
 * @property string $account_type
 * @property int|null $installed_by_user_id
 * @property array<string, string>|null $permissions
 * @property array<int, string>|null $events
 * @property Carbon|null $suspended_at
 * @property Carbon|null $uninstalled_at
 */
class GitHubInstallation extends Model
{
    protected $table = 'github_installations';

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'installation_id' => 'integer',
            'account_github_id' => 'integer',
            'permissions' => 'array',
            'events' => 'array',
            'suspended_at' => 'datetime',
            'uninstalled_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->suspended_at === null && $this->uninstalled_at === null;
    }

    /** @return BelongsTo<User, $this> */
    public function installer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'installed_by_user_id');
    }

    /** @return HasMany<Repository, $this> */
    public function repositories(): HasMany
    {
        return $this->hasMany(Repository::class, 'github_installation_id')->withoutGlobalScopes();
    }
}
