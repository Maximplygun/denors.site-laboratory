<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/bootstrap/autoload.php';
use Denors\Content\{ContentStore,ContentRegistry,ContentValidator,BlogCatalog};
$root=dirname(__DIR__);$env=\Denors\Support\Environment::load($root.'/.env');
if(!in_array($env->get('APP_ENV','staging'),['local','staging'],true))throw new RuntimeException('Local/staging only.');
$pdo=\Denors\Import\CatalogDatabase::connect($env);$store=new ContentStore($pdo);$checks=0;
$check=static function(bool $ok,string $label)use(&$checks){if(!$ok)throw new RuntimeException('FAIL: '.$label);++$checks;};
$check($store->available(),'content schema');
foreach($store->records() as $row){
    $kind=$row['content_kind'];$key=$row['content_key'];$check(in_array($kind,ContentRegistry::KINDS,true)&&preg_match('/\A[a-f0-9]{64}\z/',$key)===1&&(int)$row['version']>0,'known record format');
    $check(in_array($kind,ContentRegistry::CUSTOM,true)||ContentRegistry::definition($kind,$key)!==null,'no unapproved source URL');
    foreach(['draft_json'=>false,'published_json'=>true] as $field=>$published){if($row[$field]===null)continue;$data=json_decode($row[$field],true,flags:JSON_THROW_ON_ERROR);$post=[];foreach($data as $name=>$value)$post[$name]=is_bool($value)?($value?'1':'0'):(is_int($value)?(string)$value:$value);
        $normalized=ContentValidator::fields($kind,$post,$published);$check($normalized==$data,'valid fields and publication evidence');}
}
$base=new BlogCatalog($root.'/resources/content/blog.json');$effective=new BlogCatalog($root.'/resources/content/blog.json',$store);
$check($base->paths()===$effective->paths(),'blog paths fixed');
foreach($base->posts as $path=>$post)$check($effective->posts[$path]['published_at']===$post['published_at']&&$effective->posts[$path]['image']===$post['image'],'source date and media preserved');
foreach(require $root.'/config/information-pages.php' as $page)$check($store->information($page)->originalPath===$page->originalPath,'information URL preserved');
foreach(['service','project','review'] as $kind)foreach($store->collection($kind) as $record)$check(!isset($record['source_note'])&&!isset($record['confirmed']),'private evidence not exposed');
echo "PASS: $checks read-only content/schema/URL/publication checks. No records changed.\n";
