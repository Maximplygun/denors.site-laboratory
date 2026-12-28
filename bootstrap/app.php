<?php
declare(strict_types=1);

use Denors\Application;
use Denors\Support\Environment;
use Denors\Support\ErrorHandler;
use Denors\Support\Logger;

require_once __DIR__ . '/autoload.php';

$root = dirname(__DIR__);
ErrorHandler::register(new Logger($root . '/storage/logs'));
$environment = Environment::load($root . '/.env');
$settings = require $root . '/config/app.php';

// Production is deliberately unavailable until the approved release stage.
if (!in_array($settings['environment'], ['local', 'staging'], true)) {
    throw new RuntimeException('This build is restricted to local and staging.');
}
date_default_timezone_set('UTC');
$pdo=$environment->get('CATALOG_ENABLED','0')==='1'?\Denors\Import\CatalogDatabase::connect($environment):null;
$products=$pdo?new \Denors\Import\ProductRepository($pdo):null;
$database=$pdo;
if($database===null&&($environment->get('ADMIN_ENABLED','0')==='1'||$environment->get('CONTENT_ENABLED','0')==='1'||$environment->get('SEO_ENABLED','0')==='1'))$database=\Denors\Import\CatalogDatabase::connect($environment);
$secureCookies = $settings['environment'] === 'staging' || parse_url($settings['url'], PHP_URL_SCHEME) === 'https';
$session = new \Denors\Commerce\NativeSession($root.'/storage/sessions', $secureCookies);
$commerce=$pdo && $environment->get('COMMERCE_ENABLED','0')==='1'
    ? new \Denors\Commerce\CartFlow($session,new \Denors\Commerce\OrderRepository($pdo)) : null;
$estimates=$pdo && $environment->get('ESTIMATES_ENABLED','0')==='1'
    ? new \Denors\Estimate\EstimateFlow($session,new \Denors\Estimate\EstimateRepository($pdo),require $root.'/config/estimate-services.php') : null;
$admin=$environment->get('ADMIN_ENABLED','0')==='1'
    ? new \Denors\Admin\AdminAuth(new \Denors\Admin\AdminSession($root.'/storage/sessions/admin',$secureCookies),new \Denors\Admin\AdminRepository($database)) : null;
$catalogEditor=$admin!==null&&$pdo!==null&&$environment->get('ADMIN_CATALOG_ENABLED','0')==='1'?new \Denors\Admin\CatalogEditor($pdo):null;
$content=$database!==null&&$environment->get('CONTENT_ENABLED','0')==='1'?new \Denors\Content\ContentStore($database):null;
$contentEditor=$admin!==null&&$content!==null&&$environment->get('ADMIN_CONTENT_ENABLED','0')==='1'?new \Denors\Admin\ContentEditor($database,$content):null;
$contacts=\Denors\Support\ContactChannels::fromEnvironment($environment);
$requestDesk=$admin!==null&&$environment->get('ADMIN_REQUESTS_ENABLED','0')==='1'?new \Denors\Admin\RequestDesk($database):null;
$contactSettings=$requestDesk!==null?new \Denors\Admin\ContactSettings($database,$contacts):null;
$seo=$database!==null&&$environment->get('SEO_ENABLED','0')==='1'?new \Denors\Seo\SeoStore($database):null;
$seoEditor=$admin!==null&&$pdo!==null&&$seo!==null&&$environment->get('ADMIN_SEO_ENABLED','0')==='1'?new \Denors\Admin\SeoEditor($database,new \Denors\Seo\SeoRegistry($database,$content),$seo):null;
$consultation = $requestDesk && $pdo && in_array($settings['environment'],['local','staging'],true) && $requestDesk->webReady()
    ? new \Denors\Controllers\ConsultationController($session,$requestDesk,new \Denors\Commerce\ProductSelection($pdo),rtrim($settings['url'],'/'),$content)
    : null;
return new Application($root . '/resources/views', $products, $settings['url'],$commerce,$estimates,$contacts,estimateTestMode:in_array($settings['environment'],['local','staging'],true),admin:$admin,catalogEditor:$catalogEditor,content:$content,contentEditor:$contentEditor,requestDesk:$requestDesk,contactSettings:$contactSettings,seo:$seo,seoEditor:$seoEditor,consultation:$consultation,environment:$settings['environment'],adminOverview:$admin!==null?new \Denors\Admin\AdminOverview($database):null);
