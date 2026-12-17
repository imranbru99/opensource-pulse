<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ApiUsageLogResource\Pages;
use App\Models\ApiUsageLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ApiUsageLogResource extends Resource
{
    protected static ?string $model = ApiUsageLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 10;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('token_source')->badge(),
                TextColumn::make('api_type')->badge(),
                TextColumn::make('endpoint')->fontFamily('mono')->searchable(),
                TextColumn::make('http_status')->numeric(),
                TextColumn::make('cost')->numeric(),
                TextColumn::make('remaining')->numeric(),
                TextColumn::make('duration_ms')->suffix('ms'),
                TextColumn::make('created_at')->since(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListApiUsageLogs::route('/')];
    }
}
