<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__,2).'/bootstrap/autoload.php';
$root='/home/c/ci11012/denors.site-laboratory.ru';
$release=dirname(__DIR__,2);
if(!str_starts_with(realpath($release) ?: '',$root.'/releases/'))throw new RuntimeException('Staging release required.');
$file=$root.'/.env'; $env=\Denors\Support\Environment::load($file);$mode=$argv[1]??'check';
if($env->get('APP_ENV','staging')!=='staging')throw new RuntimeException('Staging environment required.');
if($mode==='check')exit($env->get('DENORS_DB_NAME')==='ci11012_denorstg'&&$env->get('DENORS_DB_PASSWORD')!==''?0:1);
$updates=[];
if($mode==='write'){
    $password=getenv('DENORS_DB_PASSWORD');
    if(!is_string($password)||$password===''||str_contains($password,"\n")||str_contains($password,"\r"))throw new RuntimeException('Invalid password input.');
    $updates=['DENORS_DB_HOST'=>'localhost','DENORS_DB_PORT'=>'3306','DENORS_DB_NAME'=>'ci11012_denorstg','DENORS_DB_USER'=>'ci11012_denorstg','DENORS_DB_PASSWORD'=>$password];
}elseif($mode==='enable')$updates=['CATALOG_ENABLED'=>'1'];
elseif($mode==='commerce')$updates=['COMMERCE_ENABLED'=>'1'];
elseif($mode==='estimates')$updates=['ESTIMATES_ENABLED'=>'1'];
elseif($mode==='admin')$updates=['ADMIN_ENABLED'=>'1'];
elseif($mode==='admin-catalog')$updates=['ADMIN_CATALOG_ENABLED'=>'1'];
elseif($mode==='admin-content')$updates=['CONTENT_ENABLED'=>'1','ADMIN_CONTENT_ENABLED'=>'1'];
elseif($mode==='admin-requests')$updates=['ADMIN_REQUESTS_ENABLED'=>'1'];
elseif($mode==='admin-seo')$updates=['SEO_ENABLED'=>'1','ADMIN_SEO_ENABLED'=>'1'];
else throw new RuntimeException('Unknown mode.');
$old=is_file($file)?file_get_contents($file):"APP_ENV=staging\n";
if(is_file($file)){$backup=$file.'.before-import-'.gmdate('YmdHis').'-'.bin2hex(random_bytes(3));if(file_put_contents($backup,$old)!==strlen($old))throw new RuntimeException('Backup write failed.');chmod($backup,0600);}
$lines=explode("\n",$old);
$lines=array_filter($lines,static function(string $line)use($updates):bool{foreach($updates as $key=>$value)if(str_starts_with($line,$key.'='))return false;return true;});
foreach($updates as $key=>$value)$lines[]=$key.'="'.$value.'"';
$temp=$file.'.tmp-'.bin2hex(random_bytes(4));$contents=implode("\n",$lines)."\n";
if(file_put_contents($temp,$contents,LOCK_EX)!==strlen($contents))throw new RuntimeException('Configuration write failed.');
chmod($temp,0600);if(!rename($temp,$file))throw new RuntimeException('Configuration switch failed.');
if(!file_exists($release.'/.env'))symlink($file,$release.'/.env');
echo "Staging configuration updated.\n";
