<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/bootstrap/autoload.php';
$root=dirname(__DIR__);$env=\Denors\Support\Environment::load($root.'/.env');
if($env->get('APP_ENV')!=='local'||$env->get('DENORS_DB_NAME')!=='denors_local')throw new RuntimeException('Browser fixture: local database only.');
$pdo=\Denors\Import\CatalogDatabase::connect($env);
if(($argv[1]??'')==='create'){
    [$priced]=(require __DIR__.'/fixtures/commerce-products.php')($pdo);$product=(new \Denors\Admin\CatalogEditor($pdo))->product((int)$priced['source_id']);
    $run=bin2hex(random_bytes(8));$email='browser-'.$run.'@day17.invalid';$password=bin2hex(random_bytes(20));
    $q=$pdo->prepare('INSERT INTO denors_admin_users (email,password_hash,role,created_at) VALUES (?,?,?,UTC_TIMESTAMP())');$q->execute([$email,password_hash($password,PASSWORD_BCRYPT,['cost'=>12]),'editor']);$actor=(int)$pdo->lastInsertId();
    $file=$root.'/storage/import/admin-catalog-fixture-'.$run.'.json';
    $data=['id'=>$actor,'email'=>$email,'password'=>$password,'product'=>$product,'change'=>(new \Denors\Catalog\CatalogChanges($pdo))->record('product',(string)$product['source_id'])];
    if(file_put_contents($file,json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),LOCK_EX)===false)throw new RuntimeException('Fixture file failed.');chmod($file,0600);echo $file;exit;
}
if(($argv[1]??'')!=='cleanup')throw new RuntimeException('create|cleanup required.');
$file=realpath($argv[2]??'');$allowed=realpath($root.'/storage/import');
if(!$file||!$allowed||dirname($file)!==$allowed||!preg_match('/\Aadmin-catalog-fixture-[a-f0-9]{16}\.json\z/',basename($file)))throw new RuntimeException('Invalid fixture path.');
$data=json_decode(file_get_contents($file),true,flags:JSON_THROW_ON_ERROR);
if(!str_ends_with($data['email'],'@day17.invalid'))throw new RuntimeException('Fixture identity mismatch.');
$pdo->beginTransaction();
try{
    $current=(new \Denors\Catalog\CatalogChanges($pdo))->apply('product',(string)$data['product']['source_id'],[]);
    $old=json_decode($data['change']['fields_json']??'{}',true);
    $prior=array_column($old['editor']['gallery']??[],'path');
    foreach ($current['editor']['gallery']??[] as $pic) {
        if (preg_match('~^/uploads/products/[a-f0-9]{32}\.webp$~D',$pic['path']) && !in_array($pic['path'],$prior,true)) unlink($root.'/public'.$pic['path']);
    }
    $q=$pdo->prepare('DELETE FROM denors_catalog_changes WHERE entity_kind=? AND entity_key=?');$q->execute(['product',(string)$data['product']['source_id']]);
    if($data['change']){$q=$pdo->prepare('INSERT INTO denors_catalog_changes (entity_kind,entity_key,fields_json,version,actor_id,updated_at) VALUES (?,?,?,?,?,?)');$q->execute(array_values($data['change']));}
    $q=$pdo->prepare("SELECT DISTINCT entity_key FROM denors_catalog_revisions WHERE actor_id=? AND entity_kind='manufacturer'");$q->execute([$data['id']]);$ids=$q->fetchAll(PDO::FETCH_COLUMN);
    $q=$pdo->prepare('DELETE FROM denors_manufacturers WHERE id=?');foreach($ids as $id)$q->execute([$id]);
    $pdo->prepare("DELETE FROM denors_catalog_changes WHERE entity_kind='attribute' AND actor_id=?")->execute([$data['id']]);
    $q=$pdo->prepare('DELETE FROM denors_catalog_revisions WHERE actor_id=?');$q->execute([$data['id']]);
    $q=$pdo->prepare('DELETE FROM denors_admin_users WHERE id=? AND email=?');$q->execute([$data['id'],$data['email']]);
    $q=$pdo->prepare('DELETE FROM denors_admin_login_limits WHERE bucket=?');foreach(['email:'.$data['email'],'pair:127.0.0.1|'.$data['email']] as $key)$q->execute([hash('sha256',$key)]);
    $pdo->commit();unlink($file);echo "Local browser fixture cleaned. Security audit retained.\n";
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
