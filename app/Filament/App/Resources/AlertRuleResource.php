<?php

declare(strict_types=1);

namespace App\Filament\App\Resources;

use App\Domain\Alerts\Enums\AlertRuleType;
use App\Domain\Alerts\Services\SsrfSafeUrlValidator;
use App\Filament\App\Resources\AlertRuleResource\Pages;
use App\Models\AlertRule;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class AlertRuleResource extends Resource
{
    protected static ?string $model = AlertRule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static ?int $navigationSort = 3;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', auth()->id());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('repository_id')
                ->relationship('repository', 'full_name')
                ->searchable()
                ->preload()
                ->label('Repository'),
            Select::make('collection_id')
                ->relationship('collection', 'name')
                ->searchable()
                ->preload()
                ->label('Or Collection'),
            Select::make('rule_type')
                ->options(collect(AlertRuleType::cases())->mapWithKeys(fn (AlertRuleType $t): array => [$t->value => $t->label()])->all())
                ->required(),
            KeyValue::make('threshold')
                ->default(['points' => '10'])
                ->required(),
            CheckboxList::make('channels')
                ->options([
                    'in_app' => 'In-app notification',
                    'email' => 'Email',
                    'webhook' => 'Signed Webhook (HTTPS)',
                    'slack' => 'Slack Webhook',
                    'discord' => 'Discord Webhook',
                ])
                ->default(['in_app', 'email'])
                ->required(),
            TextInput::make('webhook_url')
                ->url()
                ->maxLength(512)
                ->rules([
                    static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                        if (! is_string($value) || $value === '') {
                            return;
                        }
                        try {
                            app(SsrfSafeUrlValidator::class)->assertSafe($value, resolveDns: false);
                        } catch (InvalidArgumentException $e) {
                            $fail($e->getMessage());
                        }
                    },
                ]),
            TextInput::make('webhook_secret')->password()->revealable(),
            Toggle::make('is_digest')->label('Include in digest only'),
            TextInput::make('cooldown_hours')->numeric()->default(24)->minValue(1)->maxValue(720),
            Toggle::make('is_active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('repository.full_name')->label('Repository')->placeholder('Collection'),
                TextColumn::make('rule_type')->badge(),
                IconColumn::make('is_active')->boolean(),
                TextColumn::make('last_triggered_at')->since()->placeholder('Never'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAlertRules::route('/'),
            'create' => Pages\CreateAlertRule::route('/create'),
            'edit' => Pages\EditAlertRule::route('/{record}/edit'),
        ];
    }
}
