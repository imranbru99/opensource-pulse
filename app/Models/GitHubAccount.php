<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\GitHubAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $github_user_id
 * @property string $login
 * @property string|null $avatar_url
 * @property string|null $access_token
 * @property string|null $refresh_token
 * @property Carbon|null $token_expires_at
 * @property array<int, string>|null $scopes
 * @property Carbon|null $revoked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class GitHubAccount extends Model
{
    /** @use HasFactory<GitHubAccountFactory> */
    use HasFactory;

    protected $table = 'github_accounts';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'github_user_id',
        'login',
        'avatar_url',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'scopes',
        'revoked_at',
    ];

    /** @var list<string> */
    protected $hidden = [
        'access_token',
        'refresh_token',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'github_user_id' => 'integer',
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'token_expires_at' => 'datetime',
            'scopes' => 'array',
            'revoked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasActiveToken(): bool
    {
        if ($this->revoked_at !== null || empty($this->access_token)) {
            return false;
        }

        if ($this->token_expires_at !== null && $this->token_expires_at->isPast()) {
            return false;
        }

        return true;
    }

    public function revoke(): void
    {
        $this->forceFill([
            'access_token' => null,
            'refresh_token' => null,
            'revoked_at' => now(),
        ])->save();
    }
}
