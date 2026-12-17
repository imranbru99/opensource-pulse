<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Domain\Repositories\Actions\ImportRepositoryAction;
use App\Domain\Repositories\Enums\SyncTier;
use App\Filament\Admin\Resources\RepositoryResource\Pages;
use App\Models\Repository;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RepositoryResource extends Resource
{
    protected static ?string $model = Repository::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCodeBracketSquare;

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('sync_tier')
                ->options(collect(SyncTier::cases())->mapWithKeys(fn (SyncTier $t): array => [$t->value => ucfirst($t->value)])->all())
                ->required(),
            Toggle::make('is_featured')->label('Featured on homepage'),
            Toggle::make('is_opted_out')->label('Opted out (tombstoned)'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('full_name')->fontFamily('mono')->searchable()->sortable(),
                TextColumn::make('visibility')->badge(),
                TextColumn::make('sync_tier')->badge(),
                TextColumn::make('stars_count')->numeric()->sortable(),
                IconColumn::make('is_featured')->boolean(),
                IconColumn::make('is_opted_out')->boolean(),
                TextColumn::make('last_synced_at')->since()->placeholder('Never'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('forceSync')
                    ->label('Sync Now')
                    ->action(function (Repository $record): void {
                        app(ImportRepositoryAction::class)->execute($record->full_name, auth()->user(), $record->isPrivate());
                        Notification::make()->title("Sync queued for {$record->full_name}")->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageRepositories::route('/'),
        ];
    }
}
