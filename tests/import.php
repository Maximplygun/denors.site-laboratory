<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap/autoload.php';
use Denors\Import\ProductCsv;
$checks=0;
$assert=static function(bool $ok,string $message)use(&$checks):void{if(!$ok)throw new RuntimeException('FAIL: '.$message);++$checks;};
foreach (['7000.00'=>700000, '12.34'=>1234, '10,5'=>1050, '0'=>null, '0.00'=>null, ''=>null] as $price=>$expected) {
    $assert(ProductCsv::priceKopecks((string)$price)===$expected, 'exact price / unpublished empty price');
}
foreach (['-1', '1.001', '1e3', 'NaN', '1 000', '99999999999'] as $price) {
    try { ProductCsv::priceKopecks($price); $assert(false, 'invalid price accepted'); } catch (RuntimeException $error) { $assert($error->getMessage()==='Invalid product price.', 'invalid price rejected'); }
}
$assert(ProductCsv::seoText('%%title%% | %%sitename%%', 'Товар')==='Товар | Денорс', 'Yoast placeholders resolved');
try { ProductCsv::seoText('%%unknown%%', 'Товар'); $assert(false, 'unknown variable accepted'); } catch (RuntimeException $error) { $assert($error->getMessage()==='Unsupported Yoast template variable.', 'unknown variable rejected'); }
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
    $file=fopen($csv,'wb');
    fputcsv($file,['ID','Sku','Наименование товара','Заголовок H1','Title','Content','URL','Изображения','Статус','Категории товаров','Цена','_yoast_wpseo_title','_yoast_wpseo_metadesc'],';',escape:'');
    $base=['1','SKU','Название','H1','Fallback','<p>Описание</p>','https://denors.ru/product/original-Case/','','instock','Родитель>Раздел','10.25','%%title%% | %%sitename%%','Описание %%title%%'];
    fputcsv($file,$base,';',escape:'');
    foreach (['0', ''] as $i=>$price) {
        $row=$base;$row[0]=(string)($i+2);$row[6]='https://denors.ru/product/excluded-'.$i.'/';$row[10]=$price;
        fputcsv($file,$row,';',escape:'');
    }
    // Reproduce a shifted trailer: price and both SEO fields move four columns left.
    fputcsv($file,['4','SKU4','Длинный товар','H1 long','Fallback','<p>Начало','','','','','','',''],';',escape:'');
    fputcsv($file,['конец</p>"','https://denors.ru/product/repaired/','','instock','','Родитель>Раздел','123.45','%%title%%','Описание товара','','','',''],';',escape:'');
    fclose($file);
    $p=(new ProductCsv())->read($csv);
    $assert(count($p['products'])===3 && count($p['excluded_products'])===1,'zero-price product included, missing price excluded');
    $assert($p['products'][0]['price_kopecks']===1025 && $p['products'][0]['seo_title']==='Название | Денорс','extended price and SEO title');
    $assert($p['products'][0]['seo_description']==='Описание Название','SEO description separate from product content');
    $assert($p['products'][2]['price_kopecks']===12345 && $p['products'][2]['seo_title']==='Длинный товар' && $p['products'][2]['seo_description']==='Описание товара','shifted trailer price and SEO recovered');
    $assert($p['products'][2]['description_text']==='Началоконец','trailer metadata never enters product body');
}finally{unlink($csv);}
$actual=dirname(__DIR__).'/storage/import/products.json';
if(is_file($actual)){
    $p=json_decode(file_get_contents($actual),true,flags:JSON_THROW_ON_ERROR);
    $expected = $p['version'] === 2 ? 451 : 452;
    $assert(count($p['products'])===$expected,'expected included product count');
    $assert(count($p['categories'])===47,'actual hierarchy has 47 nodes');
    $assert(count($p['audit']['repairs'])===9,'nine recovered products reported');
    $assert(count(array_unique(array_column($p['products'],'source_id')))===$expected,'IDs unique');
    $assert(count(array_unique(array_column($p['products'],'original_path')))===$expected,'paths unique');
    $assert(array_sum(array_map(static fn($product)=>count($product['source_rows']),$p['products']))+array_sum(array_column($p['excluded_products']??[], 'source_record_count'))+$p['audit']['blank_records']===$p['audit']['csv_records'],'all source records accounted for');
    $manifestFile=dirname(__DIR__).'/storage/import/images.json';
    if(is_file($manifestFile)){
        $manifest=json_decode(file_get_contents($manifestFile),true,flags:JSON_THROW_ON_ERROR);
        $assert(count(array_diff_key($p['images'],$manifest))===0,'all required image URLs accounted for');
        foreach(array_intersect_key($manifest,$p['images']) as $image){
            $path=dirname(__DIR__).'/public'.($image['path']??'');
            $info=is_file($path)?@getimagesize($path):false;
            $assert($image['status']==='ok'&&$info&&$info['mime']===$image['mime']&&hash_file('sha256',$path)===$image['sha256'],'image bytes/type/checksum verified');
        }
    }
    $keys=array_column($p['categories'],null,'key');
    foreach($p['categories'] as $category)$assert($category['parent_key']===null||isset($keys[$category['parent_key']]),'parent exists');
    foreach($p['products'] as $product){
        if ($p['version'] === 2) {
            $assert($product['price_kopecks']===ProductCsv::priceKopecks($product['price_source']),'source price matched, zero mapped to null');
            $assert(!str_contains($product['seo_title'].($product['seo_description']??''),'%%'),'no raw SEO variables');
        }
        $assert(!preg_match('~</?(?:p|div|span|h[1-6]|script|style)\b~i',$product['description_text']),'actual description is plain text');
        foreach($product['categories'] as $key)$assert(isset($keys[$key]),'product category exists');
    }
}
echo "PASS: $checks import checks.\n";
