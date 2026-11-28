<div align="center">

<img src="docs/screenshots/banner.png" alt="imdb-web-scraping" width="100%">

### Scrape an IMDb title page with modern PHP

Type a title ID such as `tt0068646` and get its title, rating, genres and synopsis,<br>
parsed with the HTML5-compliant `Dom\HTMLDocument` that arrived in PHP 8.4.

![PHP](https://img.shields.io/badge/PHP_8.4-777BB4?style=flat-square&logo=php&logoColor=white)
![DOM](https://img.shields.io/badge/Dom%5CHTMLDocument-HTML5_parser-4f46e5?style=flat-square)
![Composer](https://img.shields.io/badge/Composer-885630?style=flat-square&logo=composer&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap_5.3-7952B3?style=flat-square&logo=bootstrap&logoColor=white)
![Dependencies](https://img.shields.io/badge/runtime_dependencies-0-22c55e?style=flat-square)

</div>

---

## 📸 Screenshots

<img src="docs/screenshots/results.png" alt="Results for The Godfather and Inception" width="100%">

<div align="center">
<img src="docs/screenshots/error.png" alt="Error message when the page cannot be fetched" width="70%">
</div>

## ✨ Highlights

- 🧠 **Real HTML5 parsing.** `Dom\HTMLDocument::createFromString()` with CSS selectors (`querySelector`), with no regex and no third-party library.
- 🏷️ **Stable data source.** Reads the page's `og:title` and `meta[name="description"]` (falling back to `<title>`), which change far less often than the visible markup.
- 🧼 **Clean output.** Strips the trailing ` - IMDb`, and every value is escaped with `htmlspecialchars` before rendering.
- 🛡️ **Validated input.** Only IDs matching `^tt\d+$` are accepted; anything else falls back to `tt0068646`.
- ⏱️ **Polite fetching.** A custom User-Agent, `Accept-Language: en-US` and a 10-second timeout.
- 🧱 **Small and typed.** A `final readonly` class with `declare(strict_types=1)` and PSR-4 autoloading.

## 🧭 How it works

```mermaid
flowchart LR
    U(["?id=tt0068646"]) --> V{"matches ^tt\d+$ ?"}
    V -- no --> DEF["use tt0068646"]
    V -- yes --> F
    DEF --> F["file_get_contents<br/>imdb.com/title/{id}/"]
    F --> P["Dom\HTMLDocument<br/>createFromString()"]
    P --> Q["querySelector<br/>og:title · meta description"]
    Q --> R["Bootstrap table<br/>Judul Film · Deskripsi"]
```

The scraper itself is about 40 lines:

```php
$doc = HTMLDocument::createFromString($html, LIBXML_NOERROR);

$title = $doc->querySelector('meta[property="og:title"]')?->getAttribute('content')
    ?? $doc->querySelector('title')?->textContent
    ?? '';

$description = $doc->querySelector('meta[name="description"]')?->getAttribute('content') ?? '';
```

## 🚀 Getting started

Requirements: PHP 8.4+ with `ext-dom`, and Composer.

```sh
composer install
composer serve        # php -S localhost:8000 -t public
```

Open <http://localhost:8000/?id=tt0068646>, or try `tt0111161` (The Shawshank Redemption) and `tt1375666` (Inception).

> [!NOTE]
> IMDb sometimes answers automated requests with a bot challenge page instead of the title page. When that happens the table comes back empty. Try again later, or from a different network.

Run the tests with `composer test`.

## 🔐 Security

- Title ids are validated inside `ImdbScraper` itself (`tt` + 7 to 10 digits, anchored with `\z`), so a trailing newline or CRLF can never reach the request URL.
- The scraper only talks to `https://www.imdb.com` with TLS verification on, at most 3 redirects, a 10 s timeout and a 5 MB response cap.
- Every value is escaped with `htmlspecialchars` before output. The page sends a strict Content-Security-Policy, `nosniff`, `no-referrer` and `frame-ancestors 'none'`.
- Bootstrap is loaded with Subresource Integrity. CI runs the tests and `composer audit`.

## 📁 Project structure

```
public/index.php       security headers, page rendering (Bootstrap 5)
src/ImdbScraper.php    validation, fetch + parse (App\ImdbScraper)
tests/                 PHPUnit tests (no network needed)
composer.json          PHP ^8.4, ext-dom, PSR-4 autoload, "serve" and "test" scripts
```
