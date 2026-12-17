<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\ServerTokenResource\Pages;

use App\Filament\Admin\Resources\ServerTokenResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageServerTokens extends ManageRecords
{
    protected static string $resource = ServerTokenResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
