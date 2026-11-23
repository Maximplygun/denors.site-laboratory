<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli-server') { http_response_code(404); exit(1); }
require dirname(__DIR__) . '/bootstrap/autoload.php';
$root=dirname(__DIR__); $packageFile=$root . '/storage/import/products.json';
if (!is_file($packageFile)) { http_response_code(503); exit('Prepare the import package first.'); }
$package=json_decode(file_get_contents($packageFile),true,flags:JSON_THROW_ON_ERROR);
$manifestFile=$root . '/storage/import/images.json';
$manifest=is_file($manifestFile)?json_decode(file_get_contents($manifestFile),true,flags:JSON_THROW_ON_ERROR):[];
$view=new \Denors\Support\View($root . '/resources/views');
$make=static function(array $p) use($manifest): \Denors\Catalog\ProductDetails {
    $paths=[];
    foreach($p['images'] as $image) {
        $entry=$manifest[hash('sha256',$image['url'])]??[];
        if(($entry['status']??'')==='ok')$paths[]=$entry['path'];
    }
    return new \Denors\Catalog\ProductDetails($p['name'],$p['description_text'],sku:$p['sku'],images:array_values(array_unique($paths)),h1:$p['h1'],seoTitle:$p['seo_title'],stockStatus:$p['stock_status']);
};
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
foreach($package['products'] as $product) {
    if($path===$product['original_path']) {
        header('X-Robots-Tag: noindex, nofollow, noarchive'); header('Cache-Control: no-store');
        echo $view->render('pages/product',['product'=>$make($product)]);return true;
    }
}
if($path!=='/__import-review/')return false;
header('X-Robots-Tag: noindex, nofollow, noarchive');header('Cache-Control: no-store');
$data=['action'=>'/__import-review/','values'=>$_GET,'categories'=>$package['categories']];
try{$data['query']=\Denors\Catalog\SearchQuery::fromArray($_GET);}
catch(\InvalidArgumentException $e){http_response_code(400);$data['error']=$e->getMessage();$data['query']=\Denors\Catalog\SearchQuery::fromArray([]);}
$items=[];
foreach($package['products'] as $product)$items[]=new \Denors\Catalog\SearchItem($make($product),$product['original_path']);
$data['result']=(new \Denors\Catalog\ProductSearch())->search($items,$data['query']);
echo $view->render('pages/search',$data);
