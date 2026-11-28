<?php

declare(strict_types=1);

namespace App;

use Dom\HTMLDocument;
use InvalidArgumentException;
use RuntimeException;

final readonly class ImdbScraper
{
    /** IMDb title ids: "tt" followed by 7 to 10 digits. \z (not $) so a trailing newline is rejected. */
    private const string TITLE_ID_PATTERN = '/\Att\d{7,10}\z/';

    /** Upper bound for a downloaded page, so a huge response cannot exhaust memory. */
    private const int MAX_BYTES = 5 * 1024 * 1024;

    public function __construct(
        private string $userAgent = 'Mozilla/5.0 (compatible; imdb-web-scraping/2.0)',
    ) {}

    public static function isValidTitleId(string $titleId): bool
    {
        return preg_match(self::TITLE_ID_PATTERN, $titleId) === 1;
    }

    /**
     * @return array{title: string, description: string}
     */
    public function scrape(string $titleId): array
    {
        if (!self::isValidTitleId($titleId)) {
            throw new InvalidArgumentException('Invalid IMDb title id.');
        }

        return $this->parse($this->fetch("https://www.imdb.com/title/{$titleId}/"));
    }

    /**
     * @return array{title: string, description: string}
     */
    public function parse(string $html): array
    {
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
                'follow_location' => 1,
                'max_redirects' => 3,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $html = @file_get_contents($url, false, $context, 0, self::MAX_BYTES);

        if ($html === false) {
            throw new RuntimeException('Failed to fetch the IMDb page. Please try again later.');
        }

        return $html;
    }
}
