<?php

declare(strict_types=1);

namespace App\Filament\App\Resources\AlertRuleResource\Pages;

use App\Filament\App\Resources\AlertRuleResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAlertRule extends CreateRecord
{
    protected static string $resource = AlertRuleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->id();

        return $data;
    }
}
