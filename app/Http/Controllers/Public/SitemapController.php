<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\Post;
use App\Models\Repository;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $xml = Cache::remember('public:sitemap.xml', 1800, function (): string {
            $urls = [
                url('/'),
                url('/explore'),
                url('/trending'),
                url('/compare'),
                url('/how-scoring-works'),
                url('/features'),
                url('/pricing'),
                url('/docs'),
                url('/docs/api'),
                url('/self-hosting'),
                url('/blog'),
                url('/changelog'),
                url('/about'),
                url('/contact'),
                url('/privacy'),
                url('/terms'),
                url('/data-removal'),
            ];

            // PublicRepositoryScope guarantees zero private or opted-out repos appear in sitemap
            Repository::query()->select(['owner', 'name', 'updated_at'])->chunk(500, function ($repos) use (&$urls): void {
                foreach ($repos as $repo) {
                    $urls[] = url("/r/{$repo->owner}/{$repo->name}");
                    $urls[] = url("/r/{$repo->owner}/{$repo->name}/releases");
                }
            });

            Collection::query()->where('is_public', true)->pluck('slug')->each(function (string $slug) use (&$urls): void {
                $urls[] = url("/c/{$slug}");
            });

            Post::query()->where('type', 'blog')->where('is_published', true)->pluck('slug')->each(function (string $slug) use (&$urls): void {
                $urls[] = url("/blog/{$slug}");
            });

            $entries = '';
            foreach ($urls as $u) {
                $safe = htmlspecialchars($u, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $entries .= "<url><loc>{$safe}</loc></url>\n";
            }

            return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
                ."<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n"
                .$entries
                .'</urlset>';
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $sitemap = url('/sitemap.xml');
        $body = "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /app\nDisallow: /api\nDisallow: /horizon\n\nSitemap: {$sitemap}\n";

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
