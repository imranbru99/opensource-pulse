<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\SyncRunResource\Pages;
use App\Models\SyncRun;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SyncRunResource extends Resource
{
    protected static ?string $model = SyncRun::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static ?int $navigationSort = 5;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('repository.full_name')->fontFamily('mono')->searchable(),
                TextColumn::make('trigger_type')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('current_stage'),
                TextColumn::make('progress_pct')->suffix('%'),
                TextColumn::make('error_message')->limit(40)->placeholder('—'),
                TextColumn::make('started_at')->since(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListSyncRuns::route('/')];
    }
}
