<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__,2).'/bootstrap/autoload.php';
$root=dirname(__DIR__,2);$options=getopt('',['database']);$dir=$root.'/storage/import';
foreach(array_slice($argv,1) as $argument)if($argument!=='--database')throw new RuntimeException('Usage: review.php [--database]. No apply or schema operations are supported.');
$read=static fn(string $file):array=>json_decode(file_get_contents($file),true,flags:JSON_THROW_ON_ERROR);
$files=[$dir.'/products.json',$dir.'/categories.json'];$before=array_map(static fn($f)=>hash_file('sha256',$f),$files);
$products=$read($files[0]);$categories=$read($files[1]);$report=\Denors\Import\ImportReview::packages($products,$categories);
$report['source_chain']=[['role'=>'product_price_seo','sha256'=>$products['source_sha256'],'original_bytes_verified'=>false],['role'=>'category_urls_descriptions','sha256'=>$categories['source_sha256'],'original_bytes_verified'=>false]];
foreach($products['supplemental_sources']??[] as $source)$report['source_chain'][]=['role'=>'original_product_export','sha256'=>$source['original_csv_sha256'],'approved_restored_id'=>$source['product_id'],'original_bytes_verified'=>false];
if(is_file($dir.'/categories.before-urls.json')){$previous=$read($dir.'/categories.before-urls.json');$report['source_chain'][]=['role'=>'earlier_category_seo_images','sha256'=>$previous['source_sha256']??null,'original_bytes_verified'=>false];}
$report['generated_at']=gmdate('c');$report['mode']='read_only';$report['database_checked']=isset($options['database']);
if(isset($options['database'])){
    $env=\Denors\Support\Environment::load($root.'/.env');if(!in_array($env->get('APP_ENV'),['local','staging'],true))throw new RuntimeException('Review restricted to local/staging.');
    $pdo=\Denors\Import\CatalogDatabase::connect($env);$protected=\Denors\Import\ImportReview::protectedState($pdo);
    $report['database']=\Denors\Import\ImportReview::database($pdo,$products,$categories);$after=\Denors\Import\ImportReview::protectedState($pdo);
    $report['protected_state']=$after;$report['protected_state_unchanged']=$protected===$after;
}
$report['package_bytes_unchanged']=$before===array_map(static fn($f)=>hash_file('sha256',$f),$files);
$report['review_passed']=$report['package_ready']&&$report['package_bytes_unchanged']&&(!isset($options['database'])||($report['database']['errors']===[]&&$report['protected_state_unchanged']));
$folder=$root.'/storage/audit/import-review';if(!is_dir($folder))mkdir($folder,0700,true);$target=$folder.'/latest.json';$bytes=json_encode($report,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);$temp=$target.'.tmp-'.bin2hex(random_bytes(4));
if(file_put_contents($temp,$bytes,LOCK_EX)!==strlen($bytes))throw new RuntimeException('Report write failed.');chmod($temp,0600);if(!rename($temp,$target))throw new RuntimeException('Report switch failed.');
echo $bytes,PHP_EOL;exit($report['review_passed']?0:1);
