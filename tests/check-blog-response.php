<?php
declare(strict_types=1);

// Used by the read-only HTTP smoke test; never a public endpoint.
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__).'/bootstrap/autoload.php';
set_exception_handler(static function(Throwable $error): void {
    fwrite(STDERR, $error->getMessage().PHP_EOL);
    exit(1);
});

$file = $argv[1] ?? '';
$origin = $argv[2] ?? '';
$path = $argv[3] ?? '';
if (!preg_match('~\A(?:https://denors\.site-laboratory\.ru|http://127\.0\.0\.1:[0-9]+)\z~', $origin)) {
    throw new InvalidArgumentException('Only staging or localhost allowed.');
}
$catalog = new \Denors\Content\BlogCatalog(dirname(__DIR__).'/resources/content/blog.json');
if (!in_array($path, $catalog->paths(), true)) throw new InvalidArgumentException('Unknown blog path.');
$site = new \Denors\Support\SiteUrl($origin);
$expected = $site->absolute($path);
$doc = new DOMDocument();
@$doc->loadHTML('<?xml encoding="UTF-8">'.file_get_contents($file), LIBXML_NONET);
$x = new DOMXPath($doc);
$check = static function(bool $ok, string $message) use ($path): void {
    if (!$ok) throw new RuntimeException('FAIL: '.$path.' '.$message);
};
$check($x->query('//h1')->length === 1, 'requires one H1');
$canonical = $x->query('//link[@rel="canonical"]');
$check($canonical->length === 1 && $canonical->item(0)->getAttribute('href') === $expected, 'canonical origin/path mismatch');
$og = $x->query('//meta[@property="og:url"]');
$check($og->length === 1 && $og->item(0)->getAttribute('content') === $expected, 'OG URL mismatch');
$breadcrumbs = []; $posts = [];
foreach ($x->query('//script[@type="application/ld+json"]') as $node) {
    $schema = json_decode($node->textContent, true, flags: JSON_THROW_ON_ERROR);
    if (($schema['@type']??'') === 'BreadcrumbList') $breadcrumbs[] = $schema;
    if (($schema['@type']??'') === 'BlogPosting') $posts[] = $schema;
}
$check(count($breadcrumbs) === 1, 'requires one BreadcrumbList');
$items = $breadcrumbs[0]['itemListElement']??[];
$post = $catalog->posts[$path]??null;
$expectedCount = $post ? 4 : ($path === '/blog/' ? 2 : 3);
$check(count($items) === $expectedCount && array_column($items, 'position') === range(1, $expectedCount), 'breadcrumb positions/hierarchy mismatch');
$check(($items[0]['item']??'') === $origin && ($items[1]['item']??'') === $origin.'/blog/' && ($items[$expectedCount-1]['item']??'') === $expected, 'breadcrumb origins/current page mismatch');
if ($post) {
    $check($x->query('//h1')->item(0)->textContent === $post['h1'], 'source H1 mismatch');
    $title = $x->query('//title');
    $check($title->length === 1 && $title->item(0)->textContent === $post['title'], 'source title mismatch');
    $description = $x->query('//meta[@name="description"]');
    $check($description->length === 1 && $description->item(0)->getAttribute('content') === $post['description'], 'source description mismatch');
    $category = $catalog->categories[$post['category_slug']];
    $check(($items[2]['item']??'') === $site->absolute($category['path']), 'breadcrumb category mismatch');
    $check(count($posts) === 1 && ($posts[0]['url']??'') === $expected, 'BlogPosting URL mismatch');
    $check(($posts[0]['datePublished']??'') === $post['published_at'], 'source publication date mismatch');
    $check(($posts[0]['image']??'') === $site->absolute($post['image']), 'BlogPosting image origin mismatch');
} else {
    $check($posts === [], 'archive must not claim to be an article');
}
echo 'PASS: live blog canonical/OG/structured data '.$path.PHP_EOL;
