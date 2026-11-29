<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__, 2).'/bootstrap/autoload.php';
$root = dirname(__DIR__, 2);
$package = json_decode(file_get_contents($argv[1] ?? $root.'/storage/import/products.json'), true, flags: JSON_THROW_ON_ERROR);
$manifest = json_decode(file_get_contents($root.'/storage/import/images.json'), true, flags: JSON_THROW_ON_ERROR);
foreach ($package['images'] as $key => $url) {
    $image = $manifest[$key] ?? [];
    $path = $image['path'] ?? '';
    if (($image['status'] ?? '') !== 'ok' || !\Denors\Import\ProductCsv::imageUrl('https://denors.ru'.$path)
        || !is_file($root.'/public'.$path) || hash_file('sha256', $root.'/public'.$path) !== $image['sha256']) {
        throw new RuntimeException('Required media missing or corrupt.');
    }
    echo substr($path, strlen('/wp-content/uploads/')), "\0";
}
