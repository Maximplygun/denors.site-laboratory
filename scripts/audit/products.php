<?php
declare(strict_types=1);
use Denors\Support\Environment;
use Denors\Import\{ProductRepository,CatalogDatabase};

if (PHP_SAPI!=='cli') exit(1);
$root=dirname(__DIR__,2);
require $root.'/bootstrap/autoload.php';
$env=Environment::load($root.'/.env');
if(!in_array($env->get('APP_ENV'),['local','staging'],true)) throw new RuntimeException('Local/staging only.');
$db=CatalogDatabase::connect($env);
$repo=new ProductRepository($db);
$origin=rtrim($env->get('APP_URL','https://denors.site-laboratory.ru'),'/');
$seo=$env->get('SEO_ENABLED','0')==='1'?new \Denors\Seo\SeoStore($db):null;
$app=new \Denors\Application($root.'/resources/views',$repo,$origin,seo:$seo);
$rows=$repo->paths();
$errors=$warnings=$seen=$links=[];
$limit=max(1,min(100,(int)($argv[1]??25)));
foreach ($rows as $i=>$row) {
    if ($i && $i%$limit===0) usleep(300000);
    $path=$row['original_path'];
    $res=$app->handle('GET',$path);
    $p=$repo->get((int)$row['source_id']);
    if ($res->status!==200 || !str_contains($res->headers['X-Robots-Tag']??'','noindex')) $errors[$path][]='status/robots';
    $doc=new DOMDocument();
    @$doc->loadHTML('<?xml encoding="UTF-8">'.$res->body,LIBXML_NONET);
    $x=new DOMXPath($doc);
    $fields=['title'=>'//head/title','description'=>'//head/meta[@name="description"]/@content','h1'=>'//h1',
        'canonical'=>'//link[@rel="canonical"]/@href','robots'=>'//meta[@name="robots"]/@content',
        'json'=>'//script[@type="application/ld+json"]'];
    foreach (['og:title','og:description','og:type','og:url','twitter:card','twitter:title','twitter:description'] as $key) {
        $fields[$key]='//meta[@property="'.$key.'" or @name="'.$key.'"]/@content';
    }
    $values=[];
    foreach ($fields as $key=>$query) {
        $nodes=$x->query($query);
        $v=trim($nodes->item(0)?->textContent??'');
        if ($nodes->length!==1 || $v==='') $errors[$path][]=$key;
        if (in_array($key,['title','h1','description'],true)) $seen[$key][mb_strtolower($v)][]=$path;
        $values[$key]=$v;
    }
    if ($values['canonical']!==$origin.$path || $values['og:url']!==$values['canonical'] || !str_contains($values['robots'],'noindex')) $errors[$path][]='canonical/robots';
    $graph=json_decode($values['json'],true)['@graph']??[];
    $node=$graph[0]??[];
    $trail=$graph[1]['itemListElement']??[];
    if (($node['@type']??'')!=='Product'||($graph[1]['@type']??'')!=='BreadcrumbList'||(end($trail)['item']??'')!==$origin.$path) $errors[$path][]='schema';
    if (!$p->manufacturer) $warnings[$path][]='brand';
    if (!$p->sku) $warnings[$path][]='sku';
    if (!$p->images) $warnings[$path][]='image';
    if (!trim($p->description)) $warnings[$path][]='description';
    if (\Denors\Import\ProductCsv::suspectText($p->description.$p->title.$values['description'])) $warnings[$path][]='encoding';
    if (!$p->priceKopecks) {
        if (isset($node['offers'])) $errors[$path][]='unexpected offer';
    } elseif (round(100*(float)($node['offers']['price']??0))!==(float)$p->priceKopecks || empty($node['offers']['availability'])) $errors[$path][]='price/availability';
    foreach ($x->query('//figure/img') as $image) {
        if (!trim($image->getAttribute('alt')) || !is_file($root.'/public'.rawurldecode($image->getAttribute('src')))) $errors[$path][]='image/alt';
    }
    foreach ($x->query('//main//a[@href]') as $link) {
        $url=$link->getAttribute('href');
        if (!str_starts_with($url,'/') || str_starts_with($url,'//')) continue;
        $url=explode('#',$url)[0];
        $links[$url]??=$app->handle('GET',$url)->status;
        if ($links[$url]>=400) $errors[$path][]='link '.$url;
    }
}
foreach ($seen as $key=>$groups) foreach ($groups as $paths) if(count($paths)>1) foreach ($paths as $path) $warnings[$path][]='duplicate '.$key;
$dir=$root.'/storage/audit/seo';
if(!is_dir($dir)) mkdir($dir,0700,true);
$summary=['products'=>count($rows),'links'=>count($links),'errors'=>count($errors),'warnings'=>array_count_values(array_merge([], ...array_values($warnings)))];
file_put_contents($dir.'/products.json',json_encode(['summary'=>$summary,'errors'=>$errors,'warnings'=>$warnings],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT));
echo json_encode($summary),PHP_EOL;
if ($errors) exit(1);
