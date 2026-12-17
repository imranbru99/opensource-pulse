<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\ApiUsageLogResource\Pages;

use App\Filament\Admin\Resources\ApiUsageLogResource;
use Filament\Resources\Pages\ListRecords;

class ListApiUsageLogs extends ListRecords
{
    protected static string $resource = ApiUsageLogResource::class;
}
