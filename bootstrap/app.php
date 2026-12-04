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
$commerce=$pdo && $environment->get('COMMERCE_ENABLED','0')==='1'
    ? new \Denors\Commerce\CartFlow(new \Denors\Commerce\NativeSession($root.'/storage/sessions',parse_url($settings['url'],PHP_URL_SCHEME)==='https'),new \Denors\Commerce\OrderRepository($pdo)) : null;
return new Application($root . '/resources/views', $products, $settings['url'],$commerce);
