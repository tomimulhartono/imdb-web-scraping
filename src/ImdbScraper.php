<?php

declare(strict_types=1);

namespace App;

use Dom\HTMLDocument;
use RuntimeException;

final readonly class ImdbScraper
{
    public function __construct(
        private string $userAgent = 'Mozilla/5.0 (compatible; imdb-web-scraping/2.0)',
    ) {}

    /**
     * @return array{title: string, description: string}
     */
    public function scrape(string $titleId): array
    {
        $html = $this->fetch("https://www.imdb.com/title/{$titleId}/");
        $doc = HTMLDocument::createFromString($html, LIBXML_NOERROR);

        $title = $doc->querySelector('meta[property="og:title"]')?->getAttribute('content')
            ?? $doc->querySelector('title')?->textContent
            ?? '';

        $description = $doc->querySelector('meta[name="description"]')?->getAttribute('content') ?? '';

        return [
            'title' => trim(preg_replace('/\s*-\s*IMDb$/', '', $title) ?? $title),
            'description' => trim($description),
        ];
    }

    private function fetch(string $url): string
    {
        $context = stream_context_create([
            'http' => [
                'header' => "User-Agent: {$this->userAgent}\r\nAccept-Language: en-US,en;q=0.9\r\n",
                'timeout' => 10,
            ],
        ]);

        $html = @file_get_contents($url, false, $context);

        if ($html === false) {
            throw new RuntimeException("Failed to fetch {$url}");
        }

        return $html;
    }
}
