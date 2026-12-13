<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/bootstrap/autoload.php';
$root=dirname(__DIR__);$env=\Denors\Support\Environment::load($root.'/.env');
if(!in_array($env->get('APP_ENV','staging'),['local','staging'],true))throw new RuntimeException('Local/staging only.');
$pdo=\Denors\Import\CatalogDatabase::connect($env);$store=new \Denors\Seo\SeoStore($pdo);$registry=new \Denors\Seo\SeoRegistry($pdo,$env->get('CONTENT_ENABLED','0')==='1'?new \Denors\Content\ContentStore($pdo):null);$entries=$registry->entries();$checks=0;
foreach(['denors_seo_records','denors_seo_revisions'] as $table){$pdo->query('SELECT * FROM '.$table.' LIMIT 0');++$checks;}
foreach($store->records() as $key=>$row){
    if(!isset($entries[$key])||$entries[$key]['path']!==$row['original_path'])throw new RuntimeException('Unknown SEO path.');++$checks;
    foreach(['draft_json'=>false,'published_json'=>true] as $field=>$publish){if($row[$field]===null)continue;$data=json_decode($row[$field],true,flags:JSON_THROW_ON_ERROR);if(\Denors\Admin\SeoEditor::fields($data,$publish)!==$data)throw new RuntimeException('Invalid SEO fields.');++$checks;}
}
$listing=(new \Denors\Admin\SeoEditor($pdo,$registry,$store))->listing();if(count($listing)!==count($entries))throw new RuntimeException('Missing registered paths.');++$checks;
echo 'PASS: '.$checks.' read-only SEO schema/path/publication checks; '.count($entries)." existing paths. No records changed.\n";
