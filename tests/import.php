<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap/autoload.php';
use Denors\Import\ProductCsv;
$checks=0;
$assert=static function(bool $ok,string $message)use(&$checks):void{if(!$ok)throw new RuntimeException('FAIL: '.$message);++$checks;};
$text=ProductCsv::plainText('<h2>Название</h2><p>Текст&nbsp;<strong>жирный</strong></p><script>secret()</script><style>x</style><ul><li>Один</li><li>Два</li></ul>');
$assert(!str_contains($text,'<')&&!str_contains($text,'secret')&&!str_contains($text,'style'),'HTML/executable elements removed');
$assert(str_contains($text,'Текст жирный')&&str_contains($text,"Один\n"),'entities and structure preserved');
foreach(['http://denors.ru/wp-content/uploads/a.jpg','https://evil.test/a.jpg','https://denors.ru:443/wp-content/uploads/a.jpg','https://x@denors.ru/wp-content/uploads/a.jpg','https://denors.ru/wp-content/uploads/../a.jpg'] as $url)$assert(!ProductCsv::imageUrl($url),'unsafe media rejected');
$assert(ProductCsv::imageUrl('https://denors.ru/wp-content/uploads/2025/a.jpg'),'known media allowed');
$csv=tempnam(sys_get_temp_dir(),'denors-import-');
try{
    $file=fopen($csv,'wb');
    fputcsv($file,['ID','Sku','Наименование товара','Заголовок H1','Title','Description','URL','Изображения','Статус','Категории товаров'],';',escape:'');
    fputcsv($file,['1','SKU','Название','H1','SEO Title','<p>Описание</p>','https://denors.ru/product/original-Case/','','instock','Электротехника>Инструмент, оснастка и защита'],';',escape:'');
    fclose($file);
    $p=(new ProductCsv())->read($csv);
    $assert(count($p['products'])===1&&count($p['categories'])===2,'comma inside category preserved');
    $assert($p['products'][0]['original_path']==='/product/original-Case/','path unchanged');
    $assert($p['products'][0]['name']==='Название'&&$p['products'][0]['h1']==='H1'&&$p['products'][0]['seo_title']==='SEO Title','name H1 and title distinct');
    $assert($p['products'][0]['description_text']==='Описание','plain description');
    $second=(new ProductCsv())->read($csv);
    $assert($p===$second,'normalization deterministic');
}finally{unlink($csv);}
$actual=dirname(__DIR__).'/storage/import/products.json';
if(is_file($actual)){
    $p=json_decode(file_get_contents($actual),true,flags:JSON_THROW_ON_ERROR);
    $assert(count($p['products'])===452,'actual export has 452 products');
    $assert(count($p['categories'])===47,'actual hierarchy has 47 nodes');
    $assert(count($p['audit']['repairs'])===9,'nine recovered products reported');
    $assert(count(array_unique(array_column($p['products'],'source_id')))===452,'IDs unique');
    $assert(count(array_unique(array_column($p['products'],'original_path')))===452,'paths unique');
    $assert(array_sum(array_map(static fn($product)=>count($product['source_rows']),$p['products']))+$p['audit']['blank_records']===$p['audit']['csv_records'],'all source records accounted for');
    $manifestFile=dirname(__DIR__).'/storage/import/images.json';
    if(is_file($manifestFile)){
        $manifest=json_decode(file_get_contents($manifestFile),true,flags:JSON_THROW_ON_ERROR);
        $assert(count($manifest)===count($p['images']),'all image URLs accounted for');
        foreach($manifest as $image){
            $path=dirname(__DIR__).'/public'.($image['path']??'');
            $info=is_file($path)?@getimagesize($path):false;
            $assert($image['status']==='ok'&&$info&&$info['mime']===$image['mime']&&hash_file('sha256',$path)===$image['sha256'],'image bytes/type/checksum verified');
        }
    }
    $keys=array_column($p['categories'],null,'key');
    foreach($p['categories'] as $category)$assert($category['parent_key']===null||isset($keys[$category['parent_key']]),'parent exists');
    foreach($p['products'] as $product){
        $assert(!preg_match('~</?(?:p|div|span|h[1-6]|script|style)\b~i',$product['description_text']),'actual description is plain text');
        foreach($product['categories'] as $key)$assert(isset($keys[$key]),'product category exists');
    }
}
echo "PASS: $checks import checks.\n";
