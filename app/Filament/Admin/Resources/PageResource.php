<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Domain\Releases\Services\MarkdownSanitizer;
use App\Filament\Admin\Resources\PageResource\Pages;
use App\Models\Page;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->required()->maxLength(200),
            TextInput::make('slug')->required()->unique(ignoreRecord: true)->maxLength(120),
            TextInput::make('meta_description')->maxLength(320),
            MarkdownEditor::make('body_markdown')->required(),
            Toggle::make('is_published')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable(),
                TextColumn::make('slug')->fontFamily('mono'),
                IconColumn::make('is_published')->boolean(),
                TextColumn::make('updated_at')->since(),
            ])
            ->recordActions([
                EditAction::make()->mutateFormDataUsing(static function (array $data): array {
                    $data['body_html_sanitized'] = app(MarkdownSanitizer::class)->toSafeHtml((string) ($data['body_markdown'] ?? ''));
                    $data['updated_by_user_id'] = auth()->id();

                    return $data;
                }),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManagePages::route('/')];
    }
}
