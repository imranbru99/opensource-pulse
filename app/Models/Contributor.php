<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ContributorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $github_id
 * @property string|null $login
 * @property string|null $display_name
 * @property string|null $avatar_url
 * @property string|null $company
 * @property bool $is_bot
 * @property bool $is_anonymized
 */
class Contributor extends Model
{
    /** @use HasFactory<ContributorFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'github_id' => 'integer',
            'is_bot' => 'boolean',
            'is_anonymized' => 'boolean',
        ];
    }

    /** @return HasMany<Commit, $this> */
    public function commits(): HasMany
    {
        return $this->hasMany(Commit::class);
    }

    public function displayHandle(): string
    {
        if ($this->is_anonymized) {
            return 'anonymous-contributor';
        }

        return $this->login ?? $this->display_name ?? 'unknown';
    }
}
