<?php
declare(strict_types=1);

// Public staging acceptance from the project checkout with the retained category package.
if (PHP_SAPI !== 'cli') exit(1);
$origin = 'https://denors.site-laboratory.ru';
$package = json_decode(file_get_contents(dirname(__DIR__).'/storage/import/categories.json'), true, flags: JSON_THROW_ON_ERROR);
$categories = $package['categories'];
if (count($categories) !== 54) throw new RuntimeException('Unexpected category package size');
// Expected navigation from the retained import. Direct requests still cover every URL.
$products = json_decode(file_get_contents(dirname(__DIR__).'/storage/import/products.json'), true, flags: JSON_THROW_ON_ERROR);
$parents = array_column($categories, 'parent_key', 'key');
$occupied = [];
foreach ($products['products'] as $product) {
    foreach ($product['categories'] as $key) {
        while ($key && !isset($occupied[$key])) {
            $occupied[$key] = true;
            $key = $parents[$key] ?? null;
        }
    }
}
$children = [];
foreach ($categories as $category) {
    if (!isset($occupied[$category['key']]) || $category['original_path']==='/product-category/misc/') continue;
    $children[$category['parent_key'] ?? ''][$category['original_path']] = $category['name'];
}
$manifest = json_decode(file_get_contents(dirname(__DIR__).'/storage/import/images.json'), true, flags: JSON_THROW_ON_ERROR);
$client = curl_init();
curl_setopt_array($client, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_HEADER => true,
    CURLOPT_TIMEOUT => 20,
]);
foreach ($categories as $category) {
    $path = $category['original_path'];
    if (!str_starts_with($path, '/') || str_starts_with($path, '//')) throw new RuntimeException('Invalid category path');
    curl_setopt($client, CURLOPT_URL, $origin.$path);
    $response = curl_exec($client);
    if ($response === false) throw new RuntimeException(curl_error($client));
    $headerSize = curl_getinfo($client, CURLINFO_HEADER_SIZE);
    $headers = substr($response, 0, $headerSize);
    if (curl_getinfo($client, CURLINFO_RESPONSE_CODE) !== 200 || !preg_match('/^X-Robots-Tag:.*noindex/im', $headers)) {
        throw new RuntimeException("Unexpected HTTP status or indexing header on $path");
    }
    $document = new DOMDocument();
    @$document->loadHTML('<?xml encoding="UTF-8">'.substr($response, $headerSize));
    $xpath = new DOMXPath($document);
    $headings = $xpath->query('//main//h1');
    $canonicals = $xpath->query('//head/link[@rel="canonical"]');
    if ($headings->length !== 1 || trim($headings->item(0)->textContent) !== $category['name'] ||
        $canonicals->length !== 1 || $canonicals->item(0)->getAttribute('href') !== $origin.$path) {
        throw new RuntimeException("Unexpected H1 or canonical on $path");
    }
    $fields = [
        '//head/title' => $category['seo_title'] ?? $category['name'].' — Денорс',
        '//head/meta[@name="description"]/@content' => $category['seo_description'],
        '//img[@class="search__category-image"]/@src' => $category['image_url'] === null ? null : $manifest[hash('sha256', $category['image_url'])]['path'],
        '//img[@class="search__category-image"]/@alt' => $category['image_url'] === null ? null : $category['name'],
    ];
    foreach ($fields as $selector => $expectedValue) {
        $nodes = $xpath->query($selector);
        if ($nodes->length !== ($expectedValue === null ? 0 : 1) || $nodes->item(0)?->textContent !== $expectedValue) {
            throw new RuntimeException("Mismatch $path $selector");
        }
    }
    $expected = $children[$category['key']] ?? [];
    $links = $xpath->query('//section[@aria-labelledby="catalog-sections-title"]//a[@class="catalog-category__main"]');
    foreach ($links as $link) {
        $href = $link->getAttribute('href');
        if (($expected[$href] ?? null) !== trim($link->textContent)) throw new RuntimeException("Unexpected child on $path");
        unset($expected[$href]);
    }
    if ($expected) throw new RuntimeException("Missing children on $path");
}
echo 'PASS: '.count($categories)." staging category pages, direct GET 200, noindex, canonical, H1 and child links.\n";
