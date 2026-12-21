<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit(1);
$root = dirname(__DIR__);
$manifest = json_decode(file_get_contents($root.'/storage/import/images.json'), true, flags: JSON_THROW_ON_ERROR);
if (count($manifest) !== 440) throw new RuntimeException('Unexpected image manifest size.');
$client = curl_init();
curl_setopt_array($client, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_FOLLOWLOCATION => false]);
foreach ($manifest as $key => $image) {
    $path = $image['path'];
    if ($key !== hash('sha256', $image['url']) || $image['status'] !== 'ok' || !str_starts_with($path, '/wp-content/uploads/') || str_contains($path, '..')) {
        throw new RuntimeException("Invalid manifest entry for $path");
    }
    if (hash_file('sha256', $root.'/public'.$path) !== $image['sha256']) throw new RuntimeException("Local image mismatch: $path");
    curl_setopt($client, CURLOPT_URL, 'https://denors.site-laboratory.ru'.$path);
    $bytes = curl_exec($client);
    if ($bytes === false || curl_getinfo($client, CURLINFO_RESPONSE_CODE) !== 200) throw new RuntimeException("Image request failed: $path");
    $size = getimagesizefromstring($bytes);
    if (hash('sha256', $bytes) !== $image['sha256'] || !$size || $size[0] !== $image['width'] || $size[1] !== $image['height'] ||
        $size['mime'] !== $image['mime'] || curl_getinfo($client, CURLINFO_CONTENT_TYPE) !== $image['mime']) {
        throw new RuntimeException("Image content mismatch: $path");
    }
}
echo "PASS: 440 staging images, HTTP 200, SHA256, MIME and dimensions.\n";
