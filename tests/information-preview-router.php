<?php
declare(strict_types=1);

// Never registered in Application. Local PHP development server only.
if (PHP_SAPI !== 'cli-server' || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit;
}
$root = dirname(__DIR__);
$path = explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0];
if ($path !== '/__information-preview/') return false;
require $root . '/bootstrap/autoload.php';
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Cache-Control: no-store');
header('Content-Type: text/html; charset=UTF-8');
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD');
    exit;
}
$page = require __DIR__ . '/fixtures/information-page.php';
// A local constant origin, not user-controlled Host input.
$html = (new \Denors\Support\View($root . '/resources/views'))->render('pages/information', [
    'page' => $page, 'siteUrl' => new \Denors\Support\SiteUrl('http://127.0.0.1:8113'),
]);
if ($_SERVER['REQUEST_METHOD'] !== 'HEAD') echo $html;
