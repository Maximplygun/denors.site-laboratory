<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__,2) . '/bootstrap/autoload.php';
$normalized=($argv[1]??'')==='--normalized';
$file = $argv[$normalized?2:1] ?? '';
$output = $argv[$normalized?3:2] ?? dirname(__DIR__,2) . '/storage/import/products.json';
$package = $normalized ? json_decode(file_get_contents($file),true,flags:JSON_THROW_ON_ERROR) : (new \Denors\Import\ProductCsv())->read($file);
if (!is_dir(dirname($output))) mkdir(dirname($output), 0700, true);
$temp = $output . '.tmp';
file_put_contents($temp, json_encode($package, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
rename($temp, $output);
file_put_contents(dirname($output) . '/audit.json', json_encode($package['audit'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
$categories=array_column($package['categories'],null,'key');
$clean=fopen(dirname($output).'/clean-products.csv','wb');fwrite($clean,"\xef\xbb\xbf");
$extended = $package['version'] === 2;
$header = ['ID','Sku','Наименование товара','Заголовок H1','Title','Description','URL','Изображения','Статус','Категории товаров'];
if ($extended) array_push($header, 'Цена', 'SEO Title', 'SEO Description');
fputcsv($clean,$header,';',escape:'');
foreach($package['products'] as $product){
    $chains=[];foreach($product['categories'] as $key)$chains[]=implode('>',$categories[$key]['chain']);
    $gallery=array_values(array_filter($product['images'],static fn($image)=>$image['role']==='gallery'));
    $row = [$product['source_id'],$product['sku'],$product['name'],$product['h1'],$product['seo_title'],$product['description_text'],$product['original_url'],$gallery[0]['url']??'',$product['stock_status'],implode(',',$chains)];
    if ($extended) array_push($row, $product['price_source'], $product['seo_title'], $product['seo_description']);
    fputcsv($clean,$row,';',escape:'');
}
fclose($clean);
$excluded = fopen(dirname($output).'/excluded-products.csv', 'wb');
fwrite($excluded, "\xef\xbb\xbf");
fputcsv($excluded, ['ID','URL','Цена из CSV','Причина исключения'], ';', escape:'');
foreach ($package['excluded_products'] as $product) {
    fputcsv($excluded, [$product['source_id'], $product['original_url'], $product['price_source'], $product['reason']], ';', escape:'');
}
fclose($excluded);
echo json_encode($package['audit'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
