<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__,2).'/bootstrap/autoload.php';
$root=dirname(__DIR__,2);
$package=(new \Denors\Import\CategoryCsv())->read($argv[1]??'');
$file=$root.'/storage/import/categories.json';
if(!is_dir(dirname($file)))mkdir(dirname($file),0700,true);
$bytes=json_encode($package,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
if(file_put_contents($file.'.tmp',$bytes,LOCK_EX)!==strlen($bytes) || !rename($file.'.tmp',$file))throw new RuntimeException('Category package write failed.');
echo json_encode(['categories'=>count($package['categories']),'images'=>count($package['images']),'seo_titles'=>count(array_filter(array_column($package['categories'],'seo_title'))),'seo_descriptions'=>count(array_filter(array_column($package['categories'],'seo_description'))),'urls'=>count(array_filter(array_column($package['categories'],'original_path'))),'descriptions'=>count(array_filter(array_column($package['categories'],'description_text')))],JSON_PRETTY_PRINT),PHP_EOL;
