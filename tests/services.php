<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/autoload.php';

$app=new \Denors\Application(dirname(__DIR__).'/resources/views');
$paths=array_keys(\Denors\Content\ServiceCatalog::pages());
if(count($paths)!==6) throw new RuntimeException('Expected six service paths.');
foreach($paths as $path) {
    $response=$app->handle('GET',$path);
    $html=$response->body;
    if($response->status!==200 || substr_count($html,'<h1>')!==1 ||
        !str_contains($html,'content="noindex, nofollow"') ||
        !str_contains($html,'rel="canonical" href="https://denors.site-laboratory.ru'.$path.'"') ||
        !str_contains($html,'property="og:description"') ||
        !preg_match('~<script type="application/ld\+json">(.*?)</script>~s',$html,$match)) {
        throw new RuntimeException($path);
    }
    $schema=json_decode($match[1],true,flags:JSON_THROW_ON_ERROR);
    $crumbs=$schema['breadcrumb']['itemListElement'];
    if(end($crumbs)['item']!==$schema['url']) throw new RuntimeException('Breadcrumb mismatch');
    foreach($paths as $link) {
        if(substr_count($html,'href="'.$link.'"')<2) throw new RuntimeException('Link missing '.$link);
    }
    preg_match('~<title>(.*?)</title>~',$html,$title);
    $titles[]=$title[1];
}
if(count(array_unique($titles))!==6) throw new RuntimeException('Duplicate title');
echo "PASS: six service pages, metadata, links and breadcrumbs.\n";
