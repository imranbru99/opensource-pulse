<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property string $group
 * @property string $key
 * @property mixed $value
 * @property bool $is_encrypted
 * @property int|null $updated_by_user_id
 */
class Setting extends Model
{
    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'value' => 'array',
            'is_encrypted' => 'boolean',
        ];
    }

    public static function getValue(string $group, string $key, mixed $default = null): mixed
    {
        $cacheKey = "setting:{$group}:{$key}";

        return Cache::remember($cacheKey, 300, function () use ($group, $key, $default): mixed {
            $setting = self::query()->where('group', $group)->where('key', $key)->first();
            if ($setting === null) {
                return $default;
            }

            $val = $setting->value;

            return is_array($val) && array_key_exists('v', $val) ? $val['v'] : $val;
        });
    }

    public static function setValue(string $group, string $key, mixed $value, ?int $userId = null): self
    {
        $setting = self::query()->updateOrCreate(
            ['group' => $group, 'key' => $key],
            [
                'value' => ['v' => $value],
                'updated_by_user_id' => $userId ?? auth()->id(),
            ]
        );

        Cache::forget("setting:{$group}:{$key}");

        return $setting;
    }
}
