<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\WatchlistResource\Pages;

use App\Filament\App\Resources\WatchlistResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListWatchlists extends ListRecords
{
    protected static string $resource = WatchlistResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
