<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/autoload.php';
use Denors\Catalog\CategoryTree;
$checks=0;$check=static function(bool $ok,string $label)use(&$checks){if(!$ok)throw new RuntimeException('FAIL: '.$label);++$checks;};
$tree=new CategoryTree([['key'=>'root','parent_key'=>null],['key'=>'one','parent_key'=>'root'],['key'=>'two','parent_key'=>'one'],['key'=>'three','parent_key'=>'two'],['key'=>'other','parent_key'=>null]]);
$check(array_column($tree->children(),'key')===['root','other'],'roots preserve source order');
$check(array_column($tree->children('root'),'key')===['one'],'direct children only');
$check(array_column($tree->ancestors('three'),'key')===['root','one','two','three'],'arbitrary depth breadcrumbs');
$check($tree->descendants('root')===['root','one','two','three'],'descendants');
$misc=(require dirname(__DIR__).'/config/catalog-order.php')['misc'];
$fixture=new CategoryTree([['key'=>'root','parent_key'=>null],['key'=>'one','parent_key'=>'root'],['key'=>$misc,'parent_key'=>null]]);
$metrics=['root'=>['count'=>1],'one'=>['count'=>1],$misc=>['count'=>5]];
$check(array_keys($fixture->visible($metrics)->nodes)===['root','one'],'inherited membership and occupied service category');
$metrics['root']['count']=$metrics['one']['count']=0;
$check(!$fixture->visible($metrics)->nodes,'last product removed');
$metrics['root']['count']=1;
$check(array_keys($fixture->visible($metrics)->nodes)===['root'],'first product added');
$check($tree->issues()===[],'valid hierarchy');
$copy=\Denors\Catalog\CatalogServices::resolve($tree,'three',['defaults'=>['installation'=>['title'=>'Базовое предложение']],'categories'=>['root'=>['installation'=>['title'=>'Родительское предложение']],'two'=>['installation'=>['title'=>'Уточнённое предложение']]]]);
$check($copy['installation']['title']==='Уточнённое предложение','service inheritance and child override by ID');
$bad=new CategoryTree([['key'=>'a','parent_key'=>'b'],['key'=>'b','parent_key'=>'a'],['key'=>'c','parent_key'=>'missing']]);
$check($bad->issues()===['a'=>'cycle','b'=>'cycle','c'=>'missing_parent'],'invalid hierarchy audit');
$check(count($bad->ancestors('a'))===2&&count($bad->descendants('a'))===2,'cycle traversal terminates');
try{\Denors\Estimate\CatalogContext::resolve(['catalog_service'=>'invented'],null);throw new RuntimeException('Unknown service accepted.');}catch(InvalidArgumentException){++$checks;}
$context=\Denors\Estimate\CatalogContext::resolve(['catalog_service'=>'installation'],null);$check($context['source_path']==='/shop/','known catalog service fallback');
$check(\Denors\Estimate\CatalogContext::resolve([],null)===null,'no synthetic context');
echo "PASS: $checks catalog hierarchy/context checks.\n";
