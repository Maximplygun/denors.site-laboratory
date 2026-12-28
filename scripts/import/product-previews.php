<?php
declare(strict_types=1);
use Denors\Support\Environment;
use Denors\Import\{ProductRepository,CatalogDatabase};
use Denors\Catalog\ProductPreview;

if (PHP_SAPI!=='cli') exit(1);
$root=dirname(__DIR__,2);
require $root.'/bootstrap/autoload.php';
$env=Environment::load($root.'/.env');
if(!in_array($env->get('APP_ENV'),['local','staging'],true) || !function_exists('imagewebp')) {
    throw new RuntimeException('Requires local/staging and GD WebP.');
}
$repo=new ProductRepository(CatalogDatabase::connect($env));
$count=0;
foreach ($repo->paths() as $i=>$row) {
    if ($i && $i%20===0) usleep(300000);
    foreach ($repo->get((int)$row['source_id'])->images as $path) {
        if (ProductPreview::generate($path)) ++$count;
    }
}
echo "Generated $count WebP previews. Original files unchanged.\n";
