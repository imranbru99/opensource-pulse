<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\ScoringFormulaResource\Pages;

use App\Filament\Admin\Resources\ScoringFormulaResource;
use App\Models\ScoringFormula;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageScoringFormulas extends ManageRecords
{
    protected static string $resource = ScoringFormulaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->mutateFormDataUsing(function (array $data): array {
                    $data['created_by_user_id'] = auth()->id();
                    $data['is_active'] = true;
                    $data['thresholds'] = ScoringFormula::active()->thresholds;

                    return $data;
                })
                ->after(function (ScoringFormula $record): void {
                    ScoringFormulaResource::activateNewVersion($record);
                }),
        ];
    }
}
