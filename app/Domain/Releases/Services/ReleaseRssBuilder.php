<?php

declare(strict_types=1);

namespace App\Domain\Releases\Services;

use App\Models\Repository;

final class ReleaseRssBuilder
{
    public function build(Repository $repository): string
    {
        $releases = $repository->releases()
            ->where('is_draft', false)
            ->orderByDesc('published_at')
            ->limit(30)
            ->get();

        $title = htmlspecialchars("{$repository->full_name} Releases — OpenSource Pulse", ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $link = htmlspecialchars(url("/r/{$repository->owner}/{$repository->name}/releases"), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $desc = htmlspecialchars("Release feed for {$repository->full_name} tracked by OpenSource Pulse.", ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $items = '';
        foreach ($releases as $rel) {
            $itemTitle = htmlspecialchars($rel->name ?: $rel->tag_name, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $itemLink = htmlspecialchars("https://github.com/{$repository->full_name}/releases/tag/{$rel->tag_name}", ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $pubDate = ($rel->published_at ?? $rel->created_at ?? now())->toRfc2822String();
            $body = htmlspecialchars($rel->body_html_sanitized ?: $rel->tag_name, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $guid = htmlspecialchars("ospulse:{$repository->id}:release:{$rel->tag_name}", ENT_XML1 | ENT_QUOTES, 'UTF-8');

            $items .= "<item><title>{$itemTitle}</title><link>{$itemLink}</link><guid isPermaLink=\"false\">{$guid}</guid><pubDate>{$pubDate}</pubDate><description>{$body}</description></item>\n";
        }

        return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
            .'<rss version="2.0"><channel>'
            ."<title>{$title}</title><link>{$link}</link><description>{$desc}</description>"
            .'<lastBuildDate>'.now()->toRfc2822String()."</lastBuildDate>\n"
            .$items
            .'</channel></rss>';
    }
}
