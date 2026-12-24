<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/autoload.php';
use Denors\Commerce\{Cart,ValidationException};
use Denors\Support\{ContactChannels,View};
$checks=0;
$check=static function(bool $ok,string $label)use(&$checks):void{if(!$ok)throw new RuntimeException('FAIL: '.$label);++$checks;};
$fields=[];try{Cart::customer(['name'=>'x','phone'=>'1','email'=>'bad']);}catch(ValidationException $e){$fields=$e->errors;}
foreach(['name','phone','email','consent'] as $field)$check(isset($fields[$field]),'field-specific validation');
$view=new View(dirname(__DIR__).'/resources/views',['catalogEnabled'=>true]);
$html=$view->render('components/customer-fields',['fieldErrors'=>$fields,'values'=>['name'=>'<img src=x>','phone'=>'1','email'=>'bad']]);
$d=new DOMDocument();@$d->loadHTML('<?xml encoding="UTF-8">'.$html);$x=new DOMXPath($d);
foreach(['name','phone','email','consent'] as $field){$input=$x->query('//*[@id="customer-'.$field.'"]')->item(0);$check($input?->getAttribute('aria-invalid')==='true','invalid state attached to field');$check($x->query('//*[@id="customer-'.$field.'-error"]')->length===1,'error description exists');}
$check(!str_contains($html,'<img src=x>')&&str_contains($html,'&lt;img'),'entered values escaped');
$shell=$view->render('pages/information',['page'=>new \Denors\Content\InformationPage('/fixture/','Fixture','Fixture',[],contentPending:true),'siteUrl'=>new \Denors\Support\SiteUrl()]);
$d=new DOMDocument();@$d->loadHTML('<?xml encoding="UTF-8">'.$shell);$x=new DOMXPath($d);
$check($x->query('//nav[@class="mobile-bar"]')->length===1,'single mobile bottom navigation');
$check($x->query('//dialog[@id="contact-sheet"]//a')->length===3,'only confirmed default contacts');
$check($x->query('//nav[@class="mobile-bar"]//a[@href="/shop/"]')->length===1,'shop is an ordinary link');
$check(str_contains($shell,'data-contact-fallback'),'no-JS contact fallback');
$ids=[];foreach($x->query('//*[@id]') as $node){$id=$node->getAttribute('id');$check(!isset($ids[$id]),'no duplicate IDs');$ids[$id]=true;}
foreach(['javascript:alert(1)','http://example.test/','//example.test/','https://user:pass@example.test/'] as $href){$failed=false;try{new ContactChannels([['label'=>'Invalid','href'=>$href]]);}catch(InvalidArgumentException){$failed=true;}$check($failed,'unsafe contact URL rejected');}
$services=require dirname(__DIR__).'/config/estimate-services.php';
$check(count($services)===2,'only confirmed installation and maintenance');
foreach($services as $service)$check($service['price_kopecks']===null,'unknown service prices are NULL');
$check($x->query('//nav[@class="mobile-bar"]/a')->length===4,'four mobile actions');
foreach (['Telegram'=>['https://t.me/','https://t.me.invalid/test','https://max.ru/test'],
          'MAX'=>['https://max.ru/','https://user@max.ru/test','https://t.me/test']] as $name=>$invalid) {
    foreach ($invalid as $url) $check(!ContactChannels::validMessenger($name,$url),'invalid messenger host or path');
}
$telegram=['label'=>'Telegram','href'=>'https://t.me/fixture'];
$max=['label'=>'MAX','href'=>'https://max.ru/fixture'];
foreach ([[],[$telegram],[$max],[$telegram,$max]] as $links) {
    $panel=$view->render('components/mobile-bar',['contactChannels'=>new ContactChannels([...ContactChannels::defaults()->channels,...$links])]);
    $check(str_contains($panel,'Мессенджеры')===(bool)$links,'optional messenger heading');
    $check(substr_count($panel,'target="_blank"')===count($links),'exact enabled channels');
    foreach ($links as $channel) $check(str_contains($panel,'href="'.$channel['href'].'"'),'messenger URL preserved');
}
echo "PASS: $checks Day 15 form/contact/service checks.\n";
