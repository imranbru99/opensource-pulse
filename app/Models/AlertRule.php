<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Alerts\Enums\AlertRuleType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $repository_id
 * @property int|null $collection_id
 * @property AlertRuleType $rule_type
 * @property array<string, mixed> $threshold
 * @property array<int, string> $channels
 * @property string|null $webhook_url
 * @property string|null $webhook_secret
 * @property bool $is_digest
 * @property int $cooldown_hours
 * @property bool $is_active
 * @property string $unsubscribe_token
 * @property Carbon|null $last_triggered_at
 */
class AlertRule extends Model
{
    protected $guarded = ['id'];

    /** @var list<string> */
    protected $hidden = ['webhook_secret'];

    protected static function booted(): void
    {
        static::creating(function (self $rule): void {
            if (empty($rule->unsubscribe_token)) {
                $rule->unsubscribe_token = hash('sha256', Str::random(48));
            }
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'rule_type' => AlertRuleType::class,
            'threshold' => 'array',
            'channels' => 'array',
            'webhook_secret' => 'encrypted',
            'is_digest' => 'boolean',
            'cooldown_hours' => 'integer',
            'is_active' => 'boolean',
            'last_triggered_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Repository, $this> */
    public function repository(): BelongsTo
    {
        return $this->belongsTo(Repository::class)->withoutGlobalScopes();
    }

    /** @return BelongsTo<Collection, $this> */
    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class);
    }

    /** @return HasMany<AlertEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(AlertEvent::class);
    }
}
