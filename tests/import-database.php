<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap/autoload.php';
$env=\Denors\Support\Environment::load(dirname(__DIR__).'/.env');
$pdo=\Denors\Import\CatalogDatabase::connect($env);
$repo=new \Denors\Import\ProductRepository($pdo);
$siteUrl=new \Denors\Support\SiteUrl($env->get('APP_URL','https://denors.site-laboratory.ru'));
$app=new \Denors\Application(dirname(__DIR__).'/resources/views',$repo,$siteUrl->origin);
$package=json_decode(file_get_contents(dirname(__DIR__).'/storage/import/products.json'),true,flags:JSON_THROW_ON_ERROR);
$checks=0;
foreach($package['products'] as $product){
    $dto=$repo->get($product['source_id']);
    foreach(['title'=>'name','h1'=>'h1','seoTitle'=>'seo_title','sku'=>'sku','description'=>'description_text','stockStatus'=>'stock_status'] as $property=>$key){
        if($dto->$property!==$product[$key])throw new RuntimeException('Field mismatch: '.$product['source_id'].'/'.$key);++$checks;
    }
    if ($package['version'] === 2) {
        if ($dto->priceKopecks !== $product['price_kopecks'] || $dto->seoDescription !== $product['seo_description']) throw new RuntimeException('Price/SEO description mismatch.');
        ++$checks;
    }
    $response=$app->handle('GET',$product['original_path']);
    if($response->status!==200||!str_contains($response->headers['X-Robots-Tag'],'noindex'))throw new RuntimeException('Route failed.');++$checks;
    $doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="UTF-8">'.$response->body);
    $xpath=new DOMXPath($doc);
    if($xpath->query('//h1')->length!==1||$xpath->query('//h1')->item(0)->textContent!==$product['h1'])throw new RuntimeException('H1 mismatch.');++$checks;
    if($xpath->query('//title')->item(0)->textContent!==(empty($product['source_rows'][0][11]) && $product['seo_title']===$product['name'] ? $product['name'].' — Денорс' : $product['seo_title']))throw new RuntimeException('Title mismatch.');++$checks;
    $canonical=$xpath->query('//link[@rel="canonical"]');
    if($canonical->length!==1 || $canonical->item(0)->getAttribute('href')!==$siteUrl->absolute($product['original_path']))throw new RuntimeException('Product canonical missing/duplicate/wrong.');++$checks;
    if ($package['version'] === 2) {
        $meta = $xpath->query('//meta[@name="description"]');
        if ($product['seo_description'] === null ? ($meta->length !== 1 || !str_contains($meta->item(0)->getAttribute('content'),$product['name'])) : ($meta->length !== 1 || $meta->item(0)->getAttribute('content') !== $product['seo_description'])) throw new RuntimeException('Rendered meta description mismatch.');
        $priceNodes=$xpath->query('//p[@class="product__price"]');
        if ($dto->priceKopecks === null ? $priceNodes->length !== 0 : ($priceNodes->length !== 1 || $priceNodes->item(0)->textContent !== $dto->formattedPrice())) throw new RuntimeException('Rendered price mismatch.');
        $checks += 2;
    }
    if($app->handle('POST',$product['original_path'])->status!==405)throw new RuntimeException('Method contract changed.');++$checks;
    foreach($dto->images as $path){if(!is_file(dirname(__DIR__).'/public'.$path))throw new RuntimeException('Missing image.');++$checks;}
    $links=$pdo->prepare('SELECT category_key FROM denors_product_categories WHERE source_id=?');$links->execute([$product['source_id']]);
    $actual=$links->fetchAll(PDO::FETCH_COLUMN);sort($actual);$expected=$product['categories'];sort($expected);
    if($actual!==$expected)throw new RuntimeException('Product category links mismatch.');++$checks;
}
$response=$app->handle('GET','/shop/?page=1');
if($response->status!==200 || !str_contains($response->body,'Найдено товаров: '.count($package['products'])))throw new RuntimeException('Catalog root failed.');++$checks;
$categoryNodes=$repo->categories();$expectedNodes=array_column($package['categories'],null,'key');
$categoryPackageFile=dirname(__DIR__).'/storage/import/categories.json';
if(is_file($categoryPackageFile))foreach(json_decode(file_get_contents($categoryPackageFile),true,flags:JSON_THROW_ON_ERROR)['categories'] as $node)$expectedNodes[$node['key']]=$node;
if(count($categoryNodes)!==count($expectedNodes))throw new RuntimeException('Category node count mismatch.');++$checks;
foreach($categoryNodes as $node){
    $expected=$expectedNodes[$node['key']]??null;
    if(!$expected || $expected['name']!==$node['name'] || $expected['parent_key']!==$node['parent_key'])throw new RuntimeException('Category hierarchy mismatch.');++$checks;
    $keys=[$node['key']];
    do{$before=count($keys);foreach($categoryNodes as $child)if(in_array($child['parent_key'],$keys,true)&&!in_array($child['key'],$keys,true))$keys[]=$child['key'];}while($before!==count($keys));
    $total=count(array_filter($package['products'],static fn($product)=>count(array_intersect($product['categories'],$keys))>0));
    $response=$app->handle('GET',$node['original_path']??('/shop/?category='.$node['key']));
    if($response->status!==200 || !str_contains($response->body,'Найдено товаров: '.$total.'<'))throw new RuntimeException('Category membership/descendants failed.');++$checks;
}
foreach ($package['excluded_products'] ?? [] as $excluded) {
    if ($app->handle('GET',$excluded['original_path'])->status !== 404) throw new RuntimeException('Excluded product still public.');
    $check=$pdo->prepare('SELECT COUNT(*) FROM denors_products WHERE source_id=?');$check->execute([$excluded['source_id']]);
    if ((int)$check->fetchColumn() !== 0) throw new RuntimeException('Excluded product still imported.');
    $checks += 2;
}
if ($package['version'] === 2) {
    foreach (['/shop/?min=100&max=1000','/shop/?sort=price_asc','/shop/?sort=price_desc'] as $uri) {
        $response=$app->handle('GET',$uri);
        if ($response->status !== 200 || str_contains($response->body,'Фильтрация и сортировка по цене пока недоступны.')) throw new RuntimeException('Price controls failed.');
        if (str_contains($uri, 'min=')) {
            $expected=count(array_filter($package['products'],static fn($p)=>$p['price_kopecks']!==null && $p['price_kopecks']>=10000 && $p['price_kopecks']<=100000));
            if (!str_contains($response->body,'Найдено товаров: '.$expected.'<')) throw new RuntimeException('Price filter total mismatch.');
        } else {
            $sorted=$package['products'];
            usort($sorted,static function($a,$b)use($uri){
                if ($a['price_kopecks']===null) return $b['price_kopecks']===null ? strcmp($a['original_path'],$b['original_path']) : 1;
                if ($b['price_kopecks']===null) return -1;
                return (str_ends_with($uri,'price_desc') ? $b['price_kopecks']<=>$a['price_kopecks'] : $a['price_kopecks']<=>$b['price_kopecks']) ?: strcmp($a['original_path'],$b['original_path']);
            });
            $doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="UTF-8">'.$response->body);
            $xpath=new DOMXPath($doc);
            $links=$xpath->query('//main//h3/a');
            foreach($links as $i=>$link) if ($link->getAttribute('href')!==$sorted[$i]['original_path']) throw new RuntimeException('Price sort order mismatch.');
        }
        ++$checks;
    }
}
if($app->handle('GET','/shop/?category=unknown')->status!==400)throw new RuntimeException('Invalid category accepted.');++$checks;
if($app->handle('GET','/unknown-not-in-import/')->status!==404)throw new RuntimeException('Unexpected catch-all.');
echo "PASS: $checks database/route/field/image checks across ".count($package['products'])." products.\n";
