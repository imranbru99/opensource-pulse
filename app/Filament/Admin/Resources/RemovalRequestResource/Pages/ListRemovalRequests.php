<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\RemovalRequestResource\Pages;

use App\Filament\Admin\Resources\RemovalRequestResource;
use Filament\Resources\Pages\ListRecords;

class ListRemovalRequests extends ListRecords
{
    protected static string $resource = RemovalRequestResource::class;
}
