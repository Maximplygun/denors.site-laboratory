<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__,2) . '/bootstrap/autoload.php';
$file = $argv[1] ?? '';
$output = $argv[2] ?? dirname(__DIR__,2) . '/storage/import/products.json';
$package = (new \Denors\Import\ProductCsv())->read($file);
if (!is_dir(dirname($output))) mkdir(dirname($output), 0700, true);
$temp = $output . '.tmp';
file_put_contents($temp, json_encode($package, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
rename($temp, $output);
file_put_contents(dirname($output) . '/audit.json', json_encode($package['audit'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
$categories=array_column($package['categories'],null,'key');
$clean=fopen(dirname($output).'/clean-products.csv','wb');fwrite($clean,"\xef\xbb\xbf");
fputcsv($clean,['ID','Sku','Наименование товара','Заголовок H1','Title','Description','URL','Изображения','Статус','Категории товаров'],';',escape:'');
foreach($package['products'] as $product){
    $chains=[];foreach($product['categories'] as $key)$chains[]=implode('>',$categories[$key]['chain']);
    $gallery=array_values(array_filter($product['images'],static fn($image)=>$image['role']==='gallery'));
    fputcsv($clean,[$product['source_id'],$product['sku'],$product['name'],$product['h1'],$product['seo_title'],$product['description_text'],$product['original_url'],$gallery[0]['url']??'',$product['stock_status'],implode(',',$chains)],';',escape:'');
}
fclose($clean);
echo json_encode($package['audit'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
