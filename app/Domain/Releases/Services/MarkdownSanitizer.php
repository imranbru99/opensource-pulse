<?php

declare(strict_types=1);

namespace App\Domain\Releases\Services;

use League\CommonMark\GithubFlavoredMarkdownConverter;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

final class MarkdownSanitizer
{
    private readonly GithubFlavoredMarkdownConverter $converter;

    private readonly HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $this->converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 25,
        ]);

        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowLinkSchemes(['http', 'https', 'mailto'])
            ->allowMediaSchemes(['https'])
            ->forceAttribute('a', 'rel', 'noopener noreferrer nofollow');

        $this->sanitizer = new HtmlSanitizer($config);
    }

    public function toSafeHtml(?string $markdown): string
    {
        if ($markdown === null || trim($markdown) === '') {
            return '';
        }

        $html = $this->converter->convert($markdown)->getContent();

        return $this->sanitizer->sanitize($html);
    }
}
