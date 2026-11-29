<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/autoload.php';
use Denors\Support\SiteUrl;
$checks=0;
foreach(['https://denors.site-laboratory.ru','https://denors.ru','http://127.0.0.1:8106'] as $origin){
    $url=new SiteUrl($origin.'/');
    if($url->absolute('/opssystem/controllers/')!==$origin.'/opssystem/controllers/')throw new RuntimeException('Origin/path mismatch.');++$checks;
}
foreach(['https://denors.ru/path/','https://user:password@denors.ru','https://denors.ru/?a=b','https://denors.ru/#x','http://denors.ru','javascript:alert(1)'] as $origin){
    $failed=false;try{new SiteUrl($origin);}catch(InvalidArgumentException){$failed=true;}if(!$failed)throw new RuntimeException('Invalid origin accepted.');++$checks;
}
$url=new SiteUrl();
foreach(['//evil.example/','https://evil.example/','/path?x=1'] as $path){
    $failed=false;try{$url->absolute($path);}catch(InvalidArgumentException){$failed=true;}if(!$failed)throw new RuntimeException('Invalid URL path accepted.');++$checks;
}
echo "PASS: $checks site URL checks.\n";
