<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/autoload.php';
$root=dirname(__DIR__);$env=\Denors\Support\Environment::load($root.'/.env');if(!in_array($env->get('APP_ENV'),['local','staging'],true))throw new RuntimeException('Local/staging audit only.');
$pdo=\Denors\Import\CatalogDatabase::connect($env);$repo=new \Denors\Import\ProductRepository($pdo);$categories=$repo->categories();$tree=new \Denors\Catalog\CategoryTree($categories);$metrics=$repo->categoryOverview($categories);
$visible=$tree->visible($metrics);
foreach ([0=>'товаров',1=>'товар',2=>'товара',4=>'товара',5=>'товаров',11=>'товаров',12=>'товаров',14=>'товаров',21=>'товар',22=>'товара',81=>'товар',101=>'товар',111=>'товаров',112=>'товаров',121=>'товар',124=>'товара'] as $n=>$word) {
    if (\Denors\Catalog\CategoryTree::quantity($n)!=="$n $word") throw new RuntimeException("Plural $n");
}
$checks=0;$check=static function(bool $ok,string $label)use(&$checks){if(!$ok)throw new RuntimeException('FAIL: '.$label);++$checks;};
$session=new class implements \Denors\Commerce\SessionStore{public array $data=[];public function get(string $key,mixed $default=null):mixed{return $this->data[$key]??$default;}public function set(string $key,mixed $value):void{$this->data[$key]=$value;}};
$cart=new \Denors\Commerce\CartFlow($session,new \Denors\Commerce\OrderRepository($pdo));$estimates=new \Denors\Estimate\EstimateFlow($session,new \Denors\Estimate\EstimateRepository($pdo),require $root.'/config/estimate-services.php');
$app=new \Denors\Application($root.'/resources/views',$repo,commerce:$cart,estimates:$estimates);
$dom=static function($html){$doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="UTF-8">'.$html);return new DOMXPath($doc);};
$response=$app->handle('GET','/shop/');$xp=$dom($response->body);
$check($response->status===200,'landing status');$check($xp->query('//a[@class="catalog-category__main"]')->length===count($visible->children()),'root cards only');
$check($xp->query('//li[contains(@class,"catalog-product")]')->length===0&&!str_contains($response->body,'Найдено товаров:'),'no global products on landing');
$check($xp->query('//input[@name="min"]')->length===0&&$xp->query('//input[@name="q"]')->length===1,'compact landing search');
$check($xp->query('//a[@href="/shop/?page=1"]')->length===1,'compatible all products access');
$check($xp->query('//h1')->length===1&&$xp->query('//h1')->item(0)->textContent==='Каталог оборудования','heading retained');
$graph=json_decode($xp->query('//script[@type="application/ld+json"]')->item(0)->textContent,true,flags:JSON_THROW_ON_ERROR)['@graph'];
$list=array_column($graph,null,'@type')['ItemList'];
$urls=[];
foreach($xp->query('//a[@class="catalog-category__main"]') as $link)$urls[]=$link->getAttribute('href');
$check($list['numberOfItems']===count($urls) && array_map(static fn($item)=>parse_url($item['url'],PHP_URL_PATH),$list['itemListElement'])===$urls,'ItemList matches visible order');
$check(!in_array('/product-category/misc/',$urls,true)&&!str_contains($response->body,'catalog-main-q'),'misc and duplicate form excluded');
$all=$app->handle('GET','/shop/?page=1');$xp=$dom($all->body);$check($xp->query('//li[contains(@class,"catalog-product")]')->length===12,'all products first page');
$check($xp->query('//form[contains(@class,"catalog-product__actions")]')->length>0,'working product actions');
foreach($xp->query('//input[@name="quantity"]') as $input)$check($input->getAttribute('value')==='1','initial quantity one');
$check(str_ends_with($xp->query('//link[@rel="canonical"]')->item(0)->getAttribute('href'),'/shop/?page=1'),'product list canonical');
$page2=$app->handle('GET','/shop/?page=2');$check($page2->status===200&&str_contains($page2->body,'href="/shop/?page=1"'),'old global pagination retained');
$check($app->handle('GET','/shop/?page=999999')->status===404,'out of range stays 404');
$check($app->handle('GET','/shop/?min[]=bad')->status===400,'malformed filters');
$product=$pdo->query("SELECT source_id,sku FROM denors_products WHERE sku<>'' AND stock_status<>'outofstock' ORDER BY source_id LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$search=$app->handle('GET','/shop/?q='.rawurlencode($product['sku']));$xp=$dom($search->body);$check($search->status===200&&$xp->query('//li[contains(@class,"catalog-product")]')->length>0,'SKU search');
foreach($categories as $c){$path=\Denors\Catalog\CategoryLink::href($c);$page=$app->handle('GET',$path);$xp=$dom($page->body);
    $check($page->status===200&&$xp->query('//a[@class="catalog-category__main"]')->length===count($visible->children($c['key'])),'direct category cards '.$path);
    $check($xp->query('//link[@rel="canonical"]')->item(0)->getAttribute('href')==='https://denors.site-laboratory.ru'.$path,'unchanged canonical '.$path);
    $check($metrics[$c['key']]['count']===count($repo->items($tree->descendants($c['key']))),'deduplicated inherited count '.$path);
}
$key=$categories[0]['key'];$ctx=\Denors\Estimate\CatalogContext::resolve(['catalog_service'=>'installation','catalog_category'=>$key,'source_path'=>'https://evil.invalid/'],$repo);
$check($ctx['source_path']===\Denors\Catalog\CategoryLink::href($categories[0]),'context source reconstructed on server');
$check($app->handle('GET','/estimate/?view=modal&service=installation&category='.$key)->status===200,'validated context fragment');
$check($app->handle('GET','/estimate/?service=unknown')->status===400,'unknown service rejected');
$check($app->handle('GET','/estimate/?service=installation&category=unknown')->status===400,'unknown category rejected');
echo "PASS: $checks catalog landing/category/count/SEO/actions/context database checks. Read-only.\n";
