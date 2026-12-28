<?php
declare(strict_types=1);

use Denors\Support\Money;

if (PHP_SAPI !== 'cli') exit(1);
$root = dirname(__DIR__);
require $root.'/bootstrap/autoload.php';
$origin = 'https://denors.site-laboratory.ru';
$package = json_decode(file_get_contents($root.'/storage/import/products.json'), true, flags: JSON_THROW_ON_ERROR);
$products = $package['products'];
if (count($products) !== 452 || count(array_unique(array_column($products, 'original_path'))) !== 452) {
    throw new RuntimeException('Expected 452 distinct product pages.');
}
$manifest = json_decode(file_get_contents(dirname(__DIR__).'/storage/import/images.json'), true, flags: JSON_THROW_ON_ERROR);
$client = curl_init();
curl_setopt_array($client, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 25, CURLOPT_FOLLOWLOCATION => false]);
foreach ($products as $index => $product) {
    $path = $product['original_path'];
    if (!str_starts_with($path, '/') || str_starts_with($path, '//')) throw new RuntimeException('Invalid path');
    curl_setopt($client, CURLOPT_URL, $origin.$path);
    $response = curl_exec($client);
    if ($response === false) throw new RuntimeException($path.' '.curl_error($client));
    $size = curl_getinfo($client, CURLINFO_HEADER_SIZE);
    if (curl_getinfo($client, CURLINFO_RESPONSE_CODE) !== 200 || !preg_match('/^X-Robots-Tag:.*noindex/im', substr($response, 0, $size))) {
        throw new RuntimeException('HTTP status or noindex mismatch: '.$path);
    }
    $document = new DOMDocument();
    @$document->loadHTML('<?xml encoding="UTF-8">'.substr($response, $size));
    $xpath = new DOMXPath($document);
    $fields = [
        '//head/link[@rel="canonical"]/@href' => $origin.$path,
        '//head/title' => (empty($product['source_rows'][0][11]) && $product['seo_title']===$product['name'] ? $product['name'].' — Денорс' : $product['seo_title']),
        '//head/meta[@name="description"]/@content' => $product['seo_description'],
        '//main//h1' => $product['h1'],
        '//main//p[@class="product__price"]' => Money::format($product['price_kopecks']),
    ];
    foreach ($fields as $selector => $expected) {
        $nodes = $xpath->query($selector);
        if ($expected===null && str_contains($selector,'description') && $nodes->length===1 && str_contains($nodes->item(0)->textContent,$product['name'])) continue;
        if ($nodes->length !== ($expected === null ? 0 : 1) || $nodes->item(0)?->textContent !== $expected) {
            throw new RuntimeException("Mismatch $path $selector");
        }
    }
    $gallery = $xpath->query('//figure[@class="product__photo"]/img');
    $expectedPaths = [];
    foreach ($product['images'] as $image) {
        $expectedPaths[] = $manifest[hash('sha256', $image['url'])]['path'];
    }
    $expectedPaths = array_values(array_unique($expectedPaths));
    if ($gallery->length !== count($expectedPaths)) throw new RuntimeException("Gallery size mismatch: $path");
    foreach ($gallery as $position => $photo) {
        if ($photo->getAttribute('src') !== $expectedPaths[$position] ||
            $photo->getAttribute('alt') !== $product['name'].' — изображение '.($position + 1)) {
            throw new RuntimeException("Gallery mismatch: $path");
        }
    }
    if (($index + 1) % 50 === 0) echo ($index + 1)." pages checked\n";
}
echo "PASS: 452 staging product pages, paths, noindex, canonical, H1, title, description and prices.\n";
