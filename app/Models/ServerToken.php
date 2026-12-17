<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $label
 * @property string $token
 * @property string $token_hash
 * @property bool $is_active
 * @property int|null $rest_limit
 * @property int|null $rest_remaining
 * @property Carbon|null $rest_reset_at
 * @property int|null $graphql_limit
 * @property int|null $graphql_remaining
 * @property Carbon|null $graphql_reset_at
 * @property Carbon|null $last_used_at
 * @property string|null $last_error
 */
class ServerToken extends Model
{
    protected $guarded = ['id'];

    /** @var list<string> */
    protected $hidden = ['token'];

    protected static function booted(): void
    {
        static::saving(function (self $model): void {
            if ($model->isDirty('token') && $model->token !== '') {
                $model->token_hash = hash('sha256', $model->token);
            }
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'token' => 'encrypted',
            'is_active' => 'boolean',
            'rest_limit' => 'integer',
            'rest_remaining' => 'integer',
            'rest_reset_at' => 'datetime',
            'graphql_limit' => 'integer',
            'graphql_remaining' => 'integer',
            'graphql_reset_at' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }
}
