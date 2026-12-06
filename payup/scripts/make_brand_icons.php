<?php
// Writes the app / browser icons (navy monogram) into assets/. Run: php scripts/make_brand_icons.php
declare(strict_types=1);
define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/lib/brandlogo.php';
$out = [
    'favicon-32.png' => [32, true],
    'apple-touch-icon.png' => [180, false],
    'farepay-icon-192.png' => [192, false],
    'farepay-icon.png' => [512, false],
];
foreach ($out as $f => [$size, $rounded]) {
    file_put_contents(APP_ROOT . '/assets/' . $f, brand_mark_png($size, $rounded));
    echo $f, "\n";
}
