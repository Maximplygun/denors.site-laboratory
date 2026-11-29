<?php
declare(strict_types=1);
// Restore an explicitly approved, previously excluded product from its genuine export.
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__,2).'/bootstrap/autoload.php';
$root=dirname(__DIR__,2);$id=$argv[2]??'';
if(!ctype_digit($id))throw new RuntimeException('Source CSV and numeric product ID required.');
$id=(int)$id;$file=$root.'/storage/import/products.json';
$package=json_decode(file_get_contents($file),true,flags:JSON_THROW_ON_ERROR);
foreach($package['products'] as $p)if($p['source_id']===$id){echo "Product already included.\n";exit(0);}
$excluded=null;foreach($package['excluded_products']??[] as $p)if($p['source_id']===$id)$excluded=$p;
if(!$excluded || $excluded['reason']!=='missing_price')throw new RuntimeException('Product must be a documented missing-price exclusion.');
$source=(new \Denors\Import\ProductCsv())->read($argv[1]??'');$product=null;
foreach($source['products'] as $p)if($p['source_id']===$id)$product=$p;
if(!$product || $product['original_path']!==$excluded['original_path'])throw new RuntimeException('Export identity/path mismatch.');
$product['price_kopecks']=null;$product['price_source']='';$product['seo_description']=$product['seo_description']??null;
$product['restoration_provenance']=['original_csv_sha256'=>$source['source_sha256'],'main_price_export_sha256'=>$package['source_sha256'],'reason'=>'owner_approved_missing_price','seo_description_available'=>isset($product['seo_description'])];
$backup=$file.'.before-restore-'.$id.'-'.gmdate('YmdHis');
if(!copy($file,$backup))throw new RuntimeException('Package backup failed.');chmod($backup,0600);
$package['products'][]=$product;usort($package['products'],static fn($a,$b)=>$a['source_id']<=>$b['source_id']);
$package['excluded_products']=array_values(array_filter($package['excluded_products'],static fn($p)=>$p['source_id']!==$id));
foreach($product['images'] as $image)$package['images'][hash('sha256',$image['url'])]=$image['url'];
$package['audit']['products']=count($package['products']);$package['audit']['excluded_missing_price']=0;$package['audit']['included_missing_price']=1;
$package['supplemental_sources'][]=['product_id'=>$id]+$product['restoration_provenance'];
$bytes=json_encode($package,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
if(file_put_contents($file.'.tmp',$bytes,LOCK_EX)!==strlen($bytes) || !rename($file.'.tmp',$file))throw new RuntimeException('Package update failed.');
echo "Restored approved product $id without price; original export fields retained.\n";
