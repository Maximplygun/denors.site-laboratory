<?php
declare(strict_types=1);

use Denors\Import\{ProductRepository, CatalogDatabase};
use Denors\Support\Environment;

if (PHP_SAPI !== 'cli') exit(1);
$root = dirname(__DIR__);
require $root.'/bootstrap/autoload.php';
$env = Environment::load($root.'/.env');
$repo = new ProductRepository(CatalogDatabase::connect($env));
$app = new Denors\Application($root.'/resources/views', $repo);
$check = static function (bool $ok, string $test): void {
    if (!$ok) throw new RuntimeException($test);
};
$get = static function (string $params, int $code=200) use ($app, $check): array {
    $response = $app->handle('GET','/shop/suggest/?'.$params);
    $check($response->status === $code && str_contains($response->headers['Content-Type'],'application/json')
        && str_contains($response->headers['X-Robots-Tag'],'noindex'), 'suggestion headers/status');
    return json_decode($response->body,true,flags:JSON_THROW_ON_ERROR);
};
$check($get('q=5') === [] && $get('q[]=52',400) === [], 'minimum length / malformed');
$check($get('q='.str_repeat('x',121),400) === [], 'length limit');
$check($get('q=denors-zero-results-123456') === [], 'empty results');
$check($get('q=52')[0]['sku'] === '52', 'exact SKU ranks first');
$check($get('q=fx210')[0]['url'] === '/product/kontroller-stemax-fx210/', 'model permalink');
$items = $get('q=STEMAX');
$check(count($items) === 7, 'suggestion limit');
foreach ($items as $item) {
    $check(array_keys($item) === ['url','name','sku','image','price','stock'], 'public fields only');
}
// Exercise a third level without writing to the database.
$fixture = [
    ['key'=>'root','parent_key'=>null,'original_path'=>'/example/','name'=>'Раздел'],
    ['key'=>'child','parent_key'=>'root','original_path'=>'/example/sub/','name'=>'Подраздел'],
    ['key'=>'leaf','parent_key'=>'child','original_path'=>'/example/sub/item/','name'=>'A & B'],
];
$view = new Denors\Support\View($root.'/resources/views');
$tree = $view->render('components/catalog-menu',['navigationCategories'=>$fixture]);
$check(str_contains($tree,'href="/example/sub/item/">A &amp; B</a>') && substr_count($tree,'class="catalog-branch"')===2,'third level');
$home = $app->handle('GET','/')->body;
$categories = $repo->categories();
$public = (new Denors\Catalog\CategoryTree($categories))->visible($repo->categoryOverview($categories));
foreach ($public->categories as $row) {
    if ($row['original_path']) $check(str_contains($home,'href="'.htmlspecialchars($row['original_path']).'"'), 'missing '.$row['name']);
}
$check($app->handle('GET','/shop/?q=fx210')->status === 200, 'server fallback');
echo "PASS: header links, JSON, noindex, validation, ranking, model, limits and HTML fallback.\n";
