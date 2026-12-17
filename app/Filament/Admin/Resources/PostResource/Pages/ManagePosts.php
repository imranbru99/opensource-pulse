<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\PostResource\Pages;

use App\Domain\Releases\Services\MarkdownSanitizer;
use App\Filament\Admin\Resources\PostResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePosts extends ManageRecords
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->mutateFormDataUsing(static function (array $data): array {
                $data['body_html_sanitized'] = app(MarkdownSanitizer::class)->toSafeHtml((string) ($data['body_markdown'] ?? ''));
                $data['author_user_id'] = auth()->id();
                $data['published_at'] = now();

                return $data;
            }),
        ];
    }
}
