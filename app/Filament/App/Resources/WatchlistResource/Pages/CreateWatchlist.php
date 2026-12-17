<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\WatchlistResource\Pages;

use App\Filament\App\Resources\WatchlistResource;
use Filament\Resources\Pages\CreateRecord;

class CreateWatchlist extends CreateRecord
{
    protected static string $resource = WatchlistResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->id();

        return $data;
    }
}
