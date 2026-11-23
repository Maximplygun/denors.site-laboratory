<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap/autoload.php';
$env=\Denors\Support\Environment::load(dirname(__DIR__).'/.env');
$pdo=\Denors\Import\CatalogDatabase::connect($env);
$repo=new \Denors\Import\ProductRepository($pdo);
$app=new \Denors\Application(dirname(__DIR__).'/resources/views',$repo);
$package=json_decode(file_get_contents(dirname(__DIR__).'/storage/import/products.json'),true,flags:JSON_THROW_ON_ERROR);
$checks=0;
foreach($package['products'] as $product){
    $dto=$repo->get($product['source_id']);
    foreach(['title'=>'name','h1'=>'h1','seoTitle'=>'seo_title','sku'=>'sku','description'=>'description_text','stockStatus'=>'stock_status'] as $property=>$key){
        if($dto->$property!==$product[$key])throw new RuntimeException('Field mismatch: '.$product['source_id'].'/'.$key);++$checks;
    }
    $response=$app->handle('GET',$product['original_path']);
    if($response->status!==200||!str_contains($response->headers['X-Robots-Tag'],'noindex'))throw new RuntimeException('Route failed.');++$checks;
    $doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="UTF-8">'.$response->body);
    $xpath=new DOMXPath($doc);
    if($xpath->query('//h1')->length!==1||$xpath->query('//h1')->item(0)->textContent!==$product['h1'])throw new RuntimeException('H1 mismatch.');++$checks;
    if($xpath->query('//title')->item(0)->textContent!==$product['seo_title'])throw new RuntimeException('Title mismatch.');++$checks;
    if($app->handle('POST',$product['original_path'])->status!==405)throw new RuntimeException('Method contract changed.');++$checks;
    foreach($dto->images as $path){if(!is_file(dirname(__DIR__).'/public'.$path))throw new RuntimeException('Missing image.');++$checks;}
}
$response=$app->handle('GET','/shop/');
if($response->status!==200 || !str_contains($response->body,'Найдено товаров: 452'))throw new RuntimeException('Catalog root failed.');++$checks;
foreach($repo->categories() as $node){
    $response=$app->handle('GET','/shop/?category='.$node['key']);
    if($response->status!==200 || str_contains($response->body,'Найдено товаров: 0'))throw new RuntimeException('Category membership failed.');++$checks;
}
if($app->handle('GET','/shop/?category=unknown')->status!==400)throw new RuntimeException('Invalid category accepted.');++$checks;
if($app->handle('GET','/unknown-not-in-import/')->status!==404)throw new RuntimeException('Unexpected catch-all.');
echo "PASS: $checks database/route/field/image checks across ".count($package['products'])." products.\n";
