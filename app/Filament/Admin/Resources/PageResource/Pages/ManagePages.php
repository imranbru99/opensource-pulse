<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\PageResource\Pages;

use App\Domain\Releases\Services\MarkdownSanitizer;
use App\Filament\Admin\Resources\PageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePages extends ManageRecords
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->mutateFormDataUsing(static function (array $data): array {
                $data['body_html_sanitized'] = app(MarkdownSanitizer::class)->toSafeHtml((string) ($data['body_markdown'] ?? ''));
                $data['updated_by_user_id'] = auth()->id();
                $data['published_at'] = now();

                return $data;
            }),
        ];
    }
}
