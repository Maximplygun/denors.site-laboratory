<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$root = dirname(__DIR__,2);
require $root.'/bootstrap/autoload.php';
$env = Denors\Support\Environment::load($root.'/.env');
if (!in_array($env->get('APP_ENV'), ['local','staging'], true)) exit(1);
$pdo = Denors\Import\CatalogDatabase::connect($env);
$existing = $pdo->query('SHOW INDEX FROM denors_products')->fetchAll(PDO::FETCH_ASSOC);
$names = array_column($existing,'Key_name');
$add = [];
foreach (['denors_product_sku'=>'sku', 'denors_product_name'=>'name'] as $name=>$column) {
    if (!in_array($name,$names,true)) $add[] = "ADD INDEX $name ($column(128))";
}
if (!$add) {
    echo "Search indexes already present.\n";
    exit;
}
if (($argv[1] ?? '') !== '--apply') {
    echo "Pending: ".implode(', ', $add)."\n";
    exit;
}
$pdo->exec('ALTER TABLE denors_products '.implode(', ', $add));
echo "Search indexes added.\n";
