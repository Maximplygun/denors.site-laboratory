<?php
declare(strict_types=1);
namespace Denors\Import;
use PDO;
use Denors\Support\Environment;
final class CatalogDatabase
{
    public static function connect(Environment $env): PDO
    {
        $database = $env->get('DENORS_DB_NAME');
        if (!in_array($database,['denors_local','ci11012_denorstg'],true)) throw new \RuntimeException('Unapproved catalog database.');
        $host = $env->get('DENORS_DB_HOST','127.0.0.1'); $port = $env->get('DENORS_DB_PORT','3306');
        if (!preg_match('/\A[a-zA-Z0-9_.-]+\z/',$host) || !ctype_digit($port)) throw new \RuntimeException('Invalid DB parameters.');
        return new PDO("mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4",$env->get('DENORS_DB_USER'),$env->get('DENORS_DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
    }
}
