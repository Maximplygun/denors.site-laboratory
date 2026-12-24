<?php
declare(strict_types=1);
// Local/staging, read-only DB audit. Missing legacy content is a release blocker, not a redirect map.
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__,2).'/bootstrap/autoload.php';
$root=dirname(__DIR__,2);$env=\Denors\Support\Environment::load($root.'/.env');
if(!in_array($env->get('APP_ENV','local'),['local','staging'],true))throw new RuntimeException('Audit restricted to local/staging.');
$pdo=\Denors\Import\CatalogDatabase::connect($env);$repo=new \Denors\Import\ProductRepository($pdo);
$origin=$env->get('APP_URL','https://denors.site-laboratory.ru');$site=new \Denors\Support\SiteUrl($origin);
$content=$env->get('CONTENT_ENABLED','0')==='1'?new \Denors\Content\ContentStore($pdo):null;
// Reflect real feature flags without creating browser sessions or submitting anything.
$session=new class implements \Denors\Commerce\SessionStore{private array $data=[];public function get(string $key,mixed $default=null):mixed{return $this->data[$key]??$default;}public function set(string $key,mixed $value):void{$this->data[$key]=$value;}};
$commerce=$env->get('COMMERCE_ENABLED','0')==='1'?new \Denors\Commerce\CartFlow($session,new \Denors\Commerce\OrderRepository($pdo)):null;
$estimates=$env->get('ESTIMATES_ENABLED','0')==='1'?new \Denors\Estimate\EstimateFlow($session,new \Denors\Estimate\EstimateRepository($pdo),require $root.'/config/estimate-services.php'):null;
$contacts=\Denors\Support\ContactChannels::fromEnvironment($env);
$contactSettings=$env->get('ADMIN_REQUESTS_ENABLED','0')==='1'?new \Denors\Admin\ContactSettings($pdo,$contacts):null;
$seo=$env->get('SEO_ENABLED','0')==='1'?new \Denors\Seo\SeoStore($pdo):null;
$app=new \Denors\Application($root.'/resources/views',$repo,$origin,commerce:$commerce,estimates:$estimates,content:$content,contacts:$contacts,contactSettings:$contactSettings,seo:$seo);
$paths=['/','/shop/'];foreach($repo->paths() as $p)$paths[]=$p['original_path'];
$contentPending=[];
foreach (\Denors\Content\ServiceCatalog::pages($content) as $path=>$service) {
    $paths[]=$path;
    $contentPending[]=$path; // Keep out of the launch checklist until editorial approval.
}
foreach(require $root.'/config/information-pages.php' as $page){
    $paths[]=$page->originalPath;
    if(($content?->information($page)??$page)->contentPending)$contentPending[]=$page->originalPath;
}
$blog=new \Denors\Content\BlogCatalog($root.'/resources/content/blog.json',$content);
foreach($blog->paths() as $path)$paths[]=$path;
foreach($repo->categories() as $c)if(!empty($c['original_path']))$paths[]=$c['original_path'];
if(count($paths)!==count(array_unique($paths)))throw new RuntimeException('Duplicate published paths.');
$errors=[];$checks=0;$targets=[];$assets=[];$canonicals=[];
foreach($paths as $path){
    $response=$app->handle('GET',$path);
    if($response->status!==200 || isset($response->headers['Location']))$errors[]=['path'=>$path,'issue'=>'non-200 or redirect'];++$checks;
    $doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="UTF-8">'.$response->body);$xpath=new DOMXPath($doc);
    $canonical=$xpath->query('//link[@rel="canonical"]');$expected=$path==='/'?$site->origin:$site->absolute($path);
    if($canonical->length!==1 || $canonical->item(0)->getAttribute('href')!==$expected)$errors[]=['path'=>$path,'issue'=>'missing/duplicate/wrong canonical'];++$checks;
    $canonicals[]=$expected;
    if($xpath->query('//h1')->length!==1 || $xpath->query('//title')->length!==1 || trim($xpath->query('//title')->item(0)->textContent)==='')$errors[]=['path'=>$path,'issue'=>'heading/title structure'];++$checks;
    if(!str_contains($response->headers['X-Robots-Tag']??'','noindex'))$errors[]=['path'=>$path,'issue'=>'staging noindex missing'];++$checks;
    if($site->origin==='https://denors.ru' && str_contains($response->body,'denors.site-laboratory.ru'))$errors[]=['path'=>$path,'issue'=>'technical domain leaked into production-origin HTML'];++$checks;
    foreach($xpath->query('//a[@href]') as $link){
        $href=$link->getAttribute('href');
        if(str_starts_with($href,'#')){if($xpath->query('//*[@id="'.substr($href,1).'"]')->length===0)$errors[]=['path'=>$path,'issue'=>'broken anchor','target'=>$href];continue;}
        if(!str_starts_with($href,'/') || str_starts_with($href,'//'))continue;
        if(str_contains($href,'/shop/?category='))$errors[]=['path'=>$path,'issue'=>'technical category link','target'=>$href];
        $targets[parse_url($href,PHP_URL_PATH)]=true;
    }
    foreach($xpath->query('//img[@src]|//script[@src]|//link[@href]') as $asset){
        if($asset->nodeName==='link' && $asset->getAttribute('rel')==='canonical')continue;
        $href=$asset->getAttribute($asset->nodeName==='link'?'href':'src');
        if(str_starts_with($href,'/')&&!str_starts_with($href,'//'))$assets[parse_url($href,PHP_URL_PATH)]=true;
    }
}
foreach(array_keys($targets) as $path){if(!in_array($path,$paths,true)&&$app->handle('GET',$path)->status!==200)$errors[]=['path'=>$path,'issue'=>'internal 404'];++$checks;}
foreach(array_keys($assets) as $path){if(!is_file($root.'/public'.rawurldecode($path)))$errors[]=['path'=>$path,'issue'=>'missing asset'];++$checks;}
if(count(array_unique($canonicals))!==count($paths))$errors[]=['issue'=>'canonical collision'];++$checks;
$redirects=(require $root.'/config/legacy-redirects.php')+(require $root.'/config/blog-redirects.php');
foreach($redirects as $source=>$target){
    $response=$app->handle('GET',$source);
    if($response->status!==301 || ($response->headers['Location']??'')!==$target || $app->handle('GET',$target)->status!==200 || isset($redirects[$target]))$errors[]=['path'=>$source,'issue'=>'historical redirect missing/chained'];++$checks;
}
if($app->handle('GET','/shop/?page=999999')->status!==404)$errors[]=['issue'=>'out-of-range pagination duplicates content'];++$checks;
$page2=$app->handle('GET','/shop/?page=2');
if(!str_contains($page2->body,'href="/shop/"') || str_contains($page2->body,'q=&amp;min='))$errors[]=['issue'=>'technical pagination links'];++$checks;
$legacy=[];$stream=fopen($root.'/docs/audit/legacy-urls.csv','rb');$header=fgetcsv($stream,escape:'');
while(($row=fgetcsv($stream,escape:''))!==false){$record=array_combine($header,$row);$legacy[$record['original_path']]=$record;}fclose($stream);
$missing=[];foreach($legacy as $path=>$record)if(!in_array($path,$paths,true)&&!isset($redirects[$path]))$missing[]=$record;
$byType=[];foreach($missing as $row)$byType[$row['source_sitemap']]=($byType[$row['source_sitemap']]??0)+1;
$folder=$root.'/storage/audit/seo';if(!is_dir($folder))mkdir($folder,0700,true);
$sourceStatuses=[];$liveFile=$folder.'/live-audit.json';
if(is_file($liveFile))foreach(json_decode(file_get_contents($liveFile),true,flags:JSON_THROW_ON_ERROR) as $row)if($row['kind']==='source_missing')$sourceStatuses[parse_url($row['url'],PHP_URL_PATH)]=$row['status']??null;
$liveMissing=[];$old404=[];$unknown=[];
foreach($missing as $row){$status=$sourceStatuses[$row['original_path']]??null;if($status===404)$old404[]=$row;elseif($status===200 || ($status!==null && $status>=300 && $status<400))$liveMissing[]=$row;else $unknown[]=$row;}
$report=['origin'=>$origin,'published_paths'=>count($paths),'preserved_redirects'=>count($redirects),'legacy_paths'=>count($legacy),'legacy_covered'=>count($legacy)-count($missing),'legacy_missing'=>count($missing),'live_legacy_missing'=>count($liveMissing),'already_404_on_source'=>count($old404),'source_status_unknown'=>count($unknown),'missing_by_source'=>$byType,'technical_checks'=>$checks,'technical_errors'=>$errors,'internal_targets'=>count($targets),'assets'=>count($assets),'content_pending_paths'=>$contentPending,'release_ready'=>$errors===[]&&$liveMissing===[]&&$unknown===[]&&$contentPending===[],'missing'=>$missing,'live_missing'=>$liveMissing];
file_put_contents($folder.'/local-audit.json',json_encode($report,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
unset($report['missing'],$report['live_missing']);echo json_encode($report,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),PHP_EOL;
if($errors)exit(1);
