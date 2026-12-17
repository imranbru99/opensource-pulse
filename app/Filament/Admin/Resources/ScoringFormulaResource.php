<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ScoringFormulaResource\Pages;
use App\Models\AuditLog;
use App\Models\ScoringFormula;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ScoringFormulaResource extends Resource
{
    protected static ?string $model = ScoringFormula::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('version')->required()->unique(ignoreRecord: true)->placeholder('v1.1'),
            TextInput::make('weights.activity')->label('Activity Weight')->numeric()->default(25)->required(),
            TextInput::make('weights.responsiveness')->label('Responsiveness Weight')->numeric()->default(25)->required(),
            TextInput::make('weights.contributor_resilience')->label('Contributor Resilience Weight')->numeric()->default(25)->required(),
            TextInput::make('weights.release_reliability')->label('Release Reliability Weight')->numeric()->default(15)->required(),
            TextInput::make('weights.hygiene')->label('Hygiene Weight')->numeric()->default(10)->required(),
            Textarea::make('notes')->rows(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('version')->fontFamily('mono')->sortable(),
            IconColumn::make('is_active')->boolean(),
            TextColumn::make('notes')->limit(60),
            TextColumn::make('created_at')->dateTime()->sortable(),
        ]);
    }

    public static function activateNewVersion(ScoringFormula $formula): void
    {
        ScoringFormula::query()->whereKeyNot($formula->id)->update(['is_active' => false]);
        $formula->forceFill(['is_active' => true])->save();
        AuditLog::record('scoring_formula.activated', $formula, new: ['version' => $formula->version, 'weights' => $formula->weights]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageScoringFormulas::route('/')];
    }
}
