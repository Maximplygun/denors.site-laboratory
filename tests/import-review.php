<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/autoload.php';
use Denors\Import\ImportReview;
$key=hash('sha256','fixture');$hash=str_repeat('a',64);
$category=['key'=>$key,'source_term_id'=>1,'parent_key'=>null,'name'=>'Fixture','original_url'=>'https://denors.ru/fixture/','original_path'=>'/fixture/','source_payload'=>['Term ID'=>'1']];
$product=['source_id'=>1,'sku'=>'F','name'=>'Fixture','h1'=>'Fixture','seo_title'=>'Fixture','description_text'=>'Text','original_url'=>'https://denors.ru/product/fixture/','original_path'=>'/product/fixture/','stock_status'=>'instock','price_kopecks'=>123,'price_source'=>'1.23','seo_description'=>null,'categories'=>[$key],'images'=>[],'source_rows'=>[['fixture']]];
$products=['version'=>2,'zero_price_policy'=>'include_without_price','source_sha256'=>$hash,'products'=>[$product],'excluded_products'=>[],'images'=>[]];$categories=['version'=>2,'source_sha256'=>$hash,'categories'=>[$category],'images'=>[]];
$checks=0;$check=static function(bool $ok,string $label)use(&$checks){if(!$ok)throw new RuntimeException('FAIL: '.$label);++$checks;};
$review=ImportReview::packages($products,$categories);$check($review['package_ready']&&$review['counts']['priced']===1,'valid normalized export');
$check(in_array('original_csv_bytes_not_rechecked',array_column($review['warnings'],'issue'),true),'no false original-source verification');
foreach([
    'duplicate ID'=>static function(&$p,&$c){$p['products'][]=$p['products'][0];},
    'price drift'=>static function(&$p,&$c){$p['products'][0]['price_kopecks']=124;},
    'URL drift'=>static function(&$p,&$c){$p['products'][0]['original_path']='/product/changed/';},
    'URL query'=>static function(&$p,&$c){$p['products'][0]['original_url'].='?duplicate=1';},
    'missing source row'=>static function(&$p,&$c){$p['products'][0]['source_rows']=[];},
    'unknown category'=>static function(&$p,&$c){$p['products'][0]['categories']=[str_repeat('f',64)];},
    'unsafe media'=>static function(&$p,&$c){$p['products'][0]['images']=[['url'=>'https://evil.invalid/image.php']];},
    'category cycle'=>static function(&$p,&$c){$c['categories'][0]['parent_key']=$c['categories'][0]['key'];},
    'old exclusion policy'=>static function(&$p,&$c){$p['zero_price_policy']='exclude';},
    'unapproved missing price'=>static function(&$p,&$c){$p['products'][0]['price_source']='';$p['products'][0]['price_kopecks']=null;},
] as $label=>$mutate){$p=$products;$c=$categories;$mutate($p,$c);$check(!ImportReview::packages($p,$c)['package_ready'],$label);}
$zero=$products;$zero['products'][0]['price_source']='0.00';$zero['products'][0]['price_kopecks']=null;$r=ImportReview::packages($zero,$categories);$check($r['package_ready']&&$r['counts']['zero_without_price']===1,'zero is included without price');
$missing=$zero;$missing['products'][0]['price_source']='';$proof=['reason'=>'owner_approved_missing_price','original_csv_sha256'=>str_repeat('b',64),'main_price_export_sha256'=>$hash];$missing['products'][0]['restoration_provenance']=$proof;$missing['supplemental_sources']=[['product_id'=>1]+$proof];$r=ImportReview::packages($missing,$categories);$check($r['package_ready']&&$r['counts']['approved_missing_price']===1,'approved restoration retained');
echo "PASS: $checks import-review policy/source/identity/price/media/hierarchy checks.\n";
