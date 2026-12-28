<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/bootstrap/autoload.php';
$root=dirname(__DIR__);$env=\Denors\Support\Environment::load($root.'/.env');
if(!in_array($env->get('APP_ENV','staging'),['local','staging'],true))throw new RuntimeException('Local/staging only.');
$pdo=\Denors\Import\CatalogDatabase::connect($env);$checkCount=0;
$check=static function(bool $ok,string $label)use(&$checkCount){if(!$ok)throw new RuntimeException('FAIL: '.$label);++$checkCount;};
$changes=new \Denors\Catalog\CatalogChanges($pdo);$check($changes->available(),'schema available');
$products=new \Denors\Import\ProductRepository($pdo);$paths=$products->paths();$keys=[];foreach($pdo->query('SELECT source_id,original_path FROM denors_products') as $p)$keys[(string)$p['source_id']]=$p['original_path'];
$check(count(array_unique(array_values($keys)))===count($keys),'distinct product paths');
$categories=$products->categories(true);$parents=[];foreach($categories as $c)$parents[$c['key']]=$c['parent_key'];
foreach($parents as $key=>$parent){$seen=[$key=>true];while($parent!==null){$check(array_key_exists($parent,$parents)&&!isset($seen[$parent]),'valid acyclic effective hierarchy');$seen[$parent]=true;$parent=$parents[$parent];}}
$makerIds=array_map('intval',array_column($changes->manufacturers(),'id'));
foreach($changes->records() as $row){
    $kind=$row['entity_kind'];$key=$row['entity_key'];$fields=json_decode($row['fields_json'],true,flags:JSON_THROW_ON_ERROR);
    $check(isset(\Denors\Catalog\CatalogChanges::FIELDS[$kind])&&is_array($fields)&&(int)$row['version']>0,'versioned record format');
    $check(!array_diff(array_keys($fields),\Denors\Catalog\CatalogChanges::FIELDS[$kind]),'immutable fields excluded');
    if ($kind==='attribute') continue;
    $check($kind==='product'?isset($keys[$key]):array_key_exists($key,$parents),'existing import identity');
    if($kind==='product'){
        $check(($fields['manufacturer_id']??null)===null||in_array($fields['manufacturer_id'],$makerIds,true),'manufacturer reference');
        foreach($fields['categories']??[] as $category)$check(array_key_exists($category,$parents),'category reference');
    }
}
if($paths){$first=$paths[0];$product=$products->get((int)$first['source_id']);$snapshot=(new \Denors\Commerce\ProductSelection($pdo))->items([(int)$first['source_id']=>1]);$check($product->priceKopecks===$snapshot[0]['price_kopecks']&&$product->title===$snapshot[0]['name'],'same server price/title in product and commerce');}
echo "PASS: $checkCount read-only admin catalog/schema/hierarchy/reference/commerce checks. No records changed.\n";
