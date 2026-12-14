<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/autoload.php';
$root=dirname(__DIR__);$env=\Denors\Support\Environment::load($root.'/.env');if(!in_array($env->get('APP_ENV'),['local','staging'],true))throw new RuntimeException('Local/staging review only.');
$pdo=\Denors\Import\CatalogDatabase::connect($env);$p=json_decode(file_get_contents($root.'/storage/import/products.json'),true,flags:JSON_THROW_ON_ERROR);$c=json_decode(file_get_contents($root.'/storage/import/categories.json'),true,flags:JSON_THROW_ON_ERROR);
$before=\Denors\Import\ImportReview::protectedState($pdo);$checks=0;
$check=static function(bool $ok,string $label)use(&$checks){if(!$ok)throw new RuntimeException('FAIL: '.$label);++$checks;};
$review=\Denors\Import\ImportReview::database($pdo,$p,$c);$check($review['errors']===[],'current raw imported fields match package');
$p['products'][0]['name'].=' corruption';$bad=\Denors\Import\ImportReview::database($pdo,$p,$c);$check(in_array('source_product_drift',array_column($bad['errors'],'issue'),true),'in-memory source corruption detected');
$check($before===\Denors\Import\ImportReview::protectedState($pdo),'manual fields and commercial snapshots unchanged');
foreach($before as $state)$check(!$state['available']||preg_match('/\A[a-f0-9]{64}\z/',$state['sha256'])===1,'protected output contains digest only');
echo "PASS: $checks read-only import-review/database/protected-state checks. No records changed.\n";
