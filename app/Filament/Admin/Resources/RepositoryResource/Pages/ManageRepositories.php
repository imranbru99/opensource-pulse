<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\RepositoryResource\Pages;

use App\Filament\Admin\Resources\RepositoryResource;
use Filament\Resources\Pages\ManageRecords;

class ManageRepositories extends ManageRecords
{
    protected static string $resource = RepositoryResource::class;
}
