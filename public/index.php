<?php

declare(strict_types=1);

use App\ImdbScraper;

require __DIR__ . '/../vendor/autoload.php';

header("Content-Security-Policy: default-src 'none'; style-src https://cdn.jsdelivr.net; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

$input = $_GET['id'] ?? 'tt0068646';
$titleId = is_string($input) && ImdbScraper::isValidTitleId($input) ? $input : 'tt0068646';

try {
    $movie = new ImdbScraper()->scrape($titleId);
    $error = null;
} catch (RuntimeException $e) {
    $movie = ['title' => '', 'description' => ''];
    $error = $e->getMessage();
}

$e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css"
          integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <title>IMDb</title>
</head>
<body>
<div class="container">
    <h3 class="text-center mt-3">IMDb: Ratings, Reviews, and Where to Watch the Best Movies &amp; TV Shows</h3>

    <form class="d-flex gap-2 mt-4" method="get">
        <input class="form-control" name="id" value="<?= $e($titleId) ?>" placeholder="tt0068646" pattern="tt\d{7,10}" maxlength="12">
        <button class="btn btn-primary" type="submit">Scrape</button>
    </form>

    <?php if ($error !== null): ?>
        <div class="alert alert-danger mt-4"><?= $e($error) ?></div>
    <?php endif; ?>

    <table class="table table-bordered table-striped mt-4">
        <thead class="text-center">
        <tr>
            <th scope="col">Judul Film</th>
            <th scope="col">Deskripsi</th>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td class="text-center"><?= $e($movie['title']) ?></td>
            <td><?= $e($movie['description']) ?></td>
        </tr>
        </tbody>
    </table>
</div>
</body>
</html>
