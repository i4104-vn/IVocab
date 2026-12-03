<?php
declare(strict_types=1);

$path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';

if (str_starts_with($path, '/assets/')) {
    $assetRoot = realpath(__DIR__ . '/assets');
    $assetPath = realpath(__DIR__ . $path);
    $extension = $assetPath === false ? '' : strtolower(pathinfo($assetPath, PATHINFO_EXTENSION));

    if ($assetRoot !== false && $assetPath !== false && is_file($assetPath)
        && in_array($extension, ['css', 'js', 'map', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'woff', 'woff2', 'ico'], true)
        && str_starts_with($assetPath, $assetRoot . DIRECTORY_SEPARATOR)) {
        return false;
    }
}

require __DIR__ . '/index.php';
