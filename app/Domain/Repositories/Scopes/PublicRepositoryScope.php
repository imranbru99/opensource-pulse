<?php

declare(strict_types=1);

namespace App\Domain\Repositories\Scopes;

use App\Models\Repository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Global scope enforcing strict isolation of private and opted-out repositories.
 * Call Repository::withPrivateAndOptedOut() ONLY inside authorized maintainer/admin/worker paths.
 *
 * @implements Scope<Repository>
 */
final class PublicRepositoryScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $table = $model->getTable();
        $builder->whereRaw("{$table}.visibility = ?", ['public'])
            ->whereRaw("{$table}.is_opted_out = ?", [false]);
    }
}
