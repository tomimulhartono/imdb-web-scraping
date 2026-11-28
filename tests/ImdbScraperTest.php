<?php

declare(strict_types=1);

namespace Tests;

use App\ImdbScraper;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ImdbScraperTest extends TestCase
{
    public static function invalidIds(): array
    {
        return [
            'trailing newline' => ["tt0068646\n"],
            'crlf header injection' => ["tt0068646\r\nX-Injected: 1"],
            'path traversal' => ['tt1/../../'],
            'empty' => [''],
            'too long' => ['tt' . str_repeat('1', 20)],
            'no prefix' => ['0068646'],
        ];
    }

    #[DataProvider('invalidIds')]
    public function testRejectsInvalidTitleIdBeforeAnyRequest(string $id): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new ImdbScraper())->scrape($id);
    }

    public function testAcceptsCanonicalTitleId(): void
    {
        self::assertTrue(ImdbScraper::isValidTitleId('tt0068646'));
        self::assertFalse(ImdbScraper::isValidTitleId("tt0068646\n"));
    }

    public function testParsesTitleAndDescription(): void
    {
        $html = '<html><head><title>x</title>'
            . '<meta property="og:title" content="The Godfather (1972) - IMDb">'
            . '<meta name="description" content="  A crime saga.  "></head></html>';

        self::assertSame(
            ['title' => 'The Godfather (1972)', 'description' => 'A crime saga.'],
            (new ImdbScraper())->parse($html),
        );
    }
}
