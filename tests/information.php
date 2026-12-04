<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap/autoload.php';
use Denors\Content\InformationPage;
use Denors\Support\{SiteUrl, View};

$checks = 0;
$check = static function (bool $ok, string $message) use (&$checks): void {
    if (!$ok) throw new RuntimeException('FAIL: ' . $message);
    ++$checks;
};
$reject = static function (callable $fn) use ($check): void {
    $failed = false;
    try { $fn(); } catch (InvalidArgumentException) { $failed = true; }
    $check($failed, 'invalid page data rejected');
};
$view = new View(dirname(__DIR__) . '/resources/views');
$fixture = require __DIR__ . '/fixtures/information-page.php';
$html = $view->render('pages/information', ['page' => $fixture, 'siteUrl' => new SiteUrl('https://denors.ru')]);
$doc = new DOMDocument();
@$doc->loadHTML('<?xml encoding="UTF-8">' . $html);
$xpath = new DOMXPath($doc);
$check($xpath->query('//h1')->length === 1, 'one H1');
$check($xpath->query('//main')->length === 1 && $xpath->query('//article')->length === 1, 'semantic main/article');
$check($xpath->query('//link[@rel="canonical"]')->length === 1, 'one canonical');
$check($xpath->query('//link[@rel="canonical"]')->item(0)->getAttribute('href') === 'https://denors.ru/__information-preview/', 'origin and exact path');
$check(!str_contains($html, 'denors.site-laboratory.ru'), 'no technical origin leaks');
$check($xpath->query('//meta[@property="og:url"]')->item(0)->getAttribute('content') === 'https://denors.ru/__information-preview/', 'OG canonical matches');
$check($xpath->query('//meta[@name="description"]')->item(0)->getAttribute('content') === $fixture->description, 'description preserved');
$check($xpath->query('//meta[@name="robots"]')->item(0)->getAttribute('content') === 'noindex, nofollow', 'staging noindex');
$ids = [];
foreach ($xpath->query('//*[@id]') as $node) {
    $id = $node->getAttribute('id');
    $check(!isset($ids[$id]), 'no duplicate element IDs');
    $ids[$id] = true;
}
foreach ($xpath->query('//a[starts-with(@href,"#")]') as $node) {
    $check(isset($ids[substr($node->getAttribute('href'), 1)]), 'fragment target exists');
}
$check($xpath->query('//section[starts-with(@id,"information-section-")]/h2')->length === 2, 'section headings rendered');
$check($xpath->query('//nav[@aria-labelledby="information-contents-title"]//a')->length === 2, 'contents covers all sections');
$unsafe = new InformationPage('/MiXeD%2fPath/', '<script>title</script>', '<img src=x onerror=alert(1)>', [
    ['heading' => '" onclick="evil', 'paragraphs' => ['<iframe>text</iframe>'], 'bullets' => ['<b>list</b>']],
], description: '"><script>meta</script>');
$safe = $view->render('pages/information', ['page' => $unsafe, 'siteUrl' => new SiteUrl('https://denors.ru')]);
foreach (['&lt;script&gt;title', '&lt;img', '&lt;iframe&gt;', '&lt;b&gt;list', 'https://denors.ru/MiXeD%2fPath/'] as $expected) {
    $check(str_contains($safe, $expected), 'escaping/exact path preserved');
}
$check(!str_contains($safe, '<script>title') && !str_contains($safe, '<iframe>'), 'raw markup not executed');
$check(!str_contains($safe, 'information__contents"') && !str_contains($safe, 'name="description" content=""'), 'single section has no redundant contents');
$minimal = $view->render('pages/information', ['page' => new InformationPage('/example/', 'Title', 'Heading', [['heading' => 'Section', 'paragraphs' => ['Text']]]), 'siteUrl' => new SiteUrl()]);
$check(!str_contains($minimal, 'name="description"') && !str_contains($minimal, 'og:description'), 'missing SEO description not invented');
foreach (['//evil.example/', 'https://evil.example/', '/path?query=1', '/path#hash'] as $path) {
    $reject(fn () => new InformationPage($path, 'Title', 'Heading', $fixture->sections));
}
foreach ([[], [['heading' => 'Empty']], [['heading' => 'x', 'html' => '<b>unsafe</b>']], [['heading' => 'x', 'paragraphs' => [null]]], [['heading' => 'x', 'bullets' => 'invalid']]] as $sections) {
    $reject(fn () => new InformationPage('/path/', 'Title', 'Heading', $sections));
}
$reject(fn () => new InformationPage('/path/', '', 'Heading', $fixture->sections));
$reject(fn () => $view->render('pages/information'));
// Publishing is deliberately out of scope: all 36 deferred paths remain 404.
$app = new \Denors\Application(dirname(__DIR__) . '/resources/views');
$handle = fopen(dirname(__DIR__) . '/docs/audit/seo-live-pages-not-imported.csv', 'rb');
fgetcsv($handle, escape: '');
while (($row = fgetcsv($handle, escape: '')) !== false) {
    $response = $app->handle('GET', $row[2]);
    $check($response->status === 404 && !isset($response->headers['Location']), 'deferred URL not published/redirected');
}
fclose($handle);
$check($app->handle('GET', '/__information-preview/')->status === 404, 'fixture route absent from application');
echo "PASS: $checks information template/security/SEO and deferred URL checks.\n";
