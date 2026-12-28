<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/autoload.php';

use Denors\Catalog\{ProductDetails,ProductHtml};
use Denors\Import\ProductCsv;
use Denors\Seo\ProductSeo;

$count=0;
$check=static function(bool $ok,string $label) use (&$count):void {
    if (!$ok) throw new RuntimeException($label);
    ++$count;
};
$raw='<h1>Title</h1><h3>Section</h3><h4>Note</h4><em>Italic</em><b>Bold</b><ul><li>A</li></ul><ol><li>B</li></ol>
<a href="/shop/">Shop</a><a href="https://denors.ru/" target="_blank">Site</a><a href="javascript:bad()">X</a>
<iframe src="/"></iframe><script>alert(1)</script><img src="bad" onerror="bad()"><p style="display:none" onclick="bad()">End</p>';
$safe=ProductHtml::clean($raw);
foreach (['<h2>Title','<h3>','<h4>','<strong>','<em>','<ul>','<ol>','href="/shop/"','href="https://denors.ru/"','rel="noopener noreferrer"'] as $s) $check(str_contains($safe,$s),$s);
foreach (['<h1','javascript:','iframe','script','onclick','onerror','style=','bad()'] as $s) $check(!str_contains($safe,$s),$s);
$check($safe===ProductHtml::clean($safe),'stable editor output');
$check(ProductCsv::suspectText('1 ? 2 мм')&&!ProductCsv::suspectText('1 × 2 мм'),'source encoding');
$meta=ProductCsv::metadata([...array_fill(0,13,''),'Test','{"Width":"23"}','["photo"]']);
$check($meta===['brand'=>'Test','specifications'=>['Width'=>'23'],'alts'=>['photo']],'optional export fields');
foreach (['instock'=>'InStock','onbackorder'=>'BackOrder','outofstock'=>'OutOfStock'] as $stock=>$schema) {
    $product=new ProductDetails('Test','Text',priceKopecks:12345,stockStatus:$stock,seoTitle:'Yoast',seoDescription:'Legacy',editor:['manual_title'=>'Manual']);
    $seo=ProductSeo::build(['product'=>$product,'canonical'=>'https://denors.ru/product/test/'],['/'=>'Home','/product/test/'=>'Test']);
    $offer=$seo['schema']['@graph'][0]['offers'];
    $check($offer['price']==='123.45' && $offer['availability']==='https://schema.org/'.$schema,'price and availability');
    $check($seo['title']==='Manual' && $seo['description']==='Legacy','SEO priority');
}
$empty=ProductSeo::build(['product'=>new ProductDetails('Test','')],[]);
$check(!isset($empty['schema']['@graph'][0]['offers']),'no synthetic offer');
echo "PASS: $count product editor, import and schema checks.\n";
