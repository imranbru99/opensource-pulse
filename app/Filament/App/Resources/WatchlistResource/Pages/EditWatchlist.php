<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\WatchlistResource\Pages;

use App\Filament\App\Resources\WatchlistResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditWatchlist extends EditRecord
{
    protected static string $resource = WatchlistResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
