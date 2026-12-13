<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__,2).'/bootstrap/autoload.php';
$root=dirname(__DIR__,2);$env=\Denors\Support\Environment::load($root.'/.env');
if(!in_array($env->get('APP_ENV','staging'),['local','staging'],true))throw new RuntimeException('Local/staging only.');
$pdo=\Denors\Import\CatalogDatabase::connect($env);$pdo->query('SELECT id FROM denors_admin_users LIMIT 1');
$pdo->exec(file_get_contents($root.'/database/schema/admin-seo.sql'));
echo "SEO schema ready. No metadata published, no source URL or imported data changed.\n";
