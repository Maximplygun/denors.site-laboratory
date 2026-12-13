<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__,2).'/bootstrap/autoload.php';
$root=dirname(__DIR__,2);$env=\Denors\Support\Environment::load($root.'/.env');
if(!in_array($env->get('APP_ENV','staging'),['local','staging'],true))throw new RuntimeException('Local/staging only.');
$email=strtolower(trim($argv[1]??''));$role=$argv[2]??'';
if(strlen($email)>254||!filter_var($email,FILTER_VALIDATE_EMAIL)||!in_array($role,[...\Denors\Admin\AdminAuth::ROLES,'disable'],true))throw new RuntimeException('Usage: php scripts/admin/user.php EMAIL administrator|editor|manager|disable');
$pdo=\Denors\Import\CatalogDatabase::connect($env);$pdo->beginTransaction();
try{
    if($role==='disable'){
        $q=$pdo->prepare('SELECT id FROM denors_admin_users WHERE email=? FOR UPDATE');$q->execute([$email]);$id=$q->fetchColumn();if(!$id)throw new RuntimeException('Account not found.');
        $q=$pdo->prepare('UPDATE denors_admin_users SET active=0,auth_version=auth_version+1 WHERE id=?');$q->execute([$id]);$event='cli_user_disabled';
    }else{
        $password=getenv('DENORS_ADMIN_PASSWORD');
        if(!is_string($password)||strlen($password)<12||strlen($password)>72||str_contains($password,"\0"))throw new RuntimeException('Set private DENORS_ADMIN_PASSWORD: 12–72 bytes. Never pass passwords as arguments.');
        $hash=password_hash($password,PASSWORD_BCRYPT,['cost'=>12]);unset($password);putenv('DENORS_ADMIN_PASSWORD');
        $q=$pdo->prepare('INSERT INTO denors_admin_users (email,password_hash,role,created_at) VALUES (?,?,?,UTC_TIMESTAMP())');$q->execute([$email,$hash,$role]);$id=(int)$pdo->lastInsertId();$event='cli_user_created';
    }
    (new \Denors\Admin\AdminRepository($pdo))->audit($event,null,(int)$id);$pdo->commit();echo "Admin account operation completed.\n";
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
