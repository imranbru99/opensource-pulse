<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $delivery_id
 * @property string $event
 * @property string|null $action
 * @property int|null $installation_id
 * @property int|null $repository_github_id
 * @property string $status
 * @property string|null $error_message
 * @property Carbon $received_at
 * @property Carbon|null $processed_at
 */
class WebhookDelivery extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'installation_id' => 'integer',
            'repository_github_id' => 'integer',
            'received_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }
}
