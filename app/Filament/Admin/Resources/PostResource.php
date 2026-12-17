<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources;

use App\Domain\Releases\Services\MarkdownSanitizer;
use App\Filament\Admin\Resources\PostResource\Pages;
use App\Models\Post;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')->options(['blog' => 'Blog', 'changelog' => 'Changelog'])->required()->default('blog'),
            TextInput::make('title')->required()->maxLength(200),
            TextInput::make('slug')->required()->unique(ignoreRecord: true)->maxLength(160),
            Textarea::make('excerpt')->rows(2),
            MarkdownEditor::make('body_markdown')->required(),
            Toggle::make('is_published')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('type')->badge(),
                TextColumn::make('title')->searchable(),
                IconColumn::make('is_published')->boolean(),
                TextColumn::make('published_at')->date()->sortable(),
            ])
            ->recordActions([
                EditAction::make()->mutateFormDataUsing(static function (array $data): array {
                    $data['body_html_sanitized'] = app(MarkdownSanitizer::class)->toSafeHtml((string) ($data['body_markdown'] ?? ''));

                    return $data;
                }),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManagePosts::route('/')];
    }
}
