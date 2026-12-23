<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$root = dirname(__DIR__,2);
require $root.'/bootstrap/autoload.php';
$env = Denors\Support\Environment::load($root.'/.env');
if (!in_array($env->get('APP_ENV'), ['local','staging'], true)) exit(1);
$pdo = Denors\Import\CatalogDatabase::connect($env);
if ($pdo->query("SHOW COLUMNS FROM denors_inquiries LIKE 'web_context'")->fetch()) {
    echo "Consultation schema ready.\n";
    exit;
}
if (($argv[1] ?? '') !== '--apply') {
    echo "Pending: database/schema/consultation.sql\n";
    exit;
}
$pdo->exec(file_get_contents($root.'/database/schema/consultation.sql'));
echo "Consultation schema updated.\n";
