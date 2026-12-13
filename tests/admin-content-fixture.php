<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/bootstrap/autoload.php';
$root=dirname(__DIR__);$env=\Denors\Support\Environment::load($root.'/.env');
if($env->get('APP_ENV')!=='local'||$env->get('DENORS_DB_NAME')!=='denors_local')throw new RuntimeException('Content browser fixture: local database only.');
$pdo=\Denors\Import\CatalogDatabase::connect($env);$store=new \Denors\Content\ContentStore($pdo);if(!$store->available())throw new RuntimeException('Content schema required.');
if(($argv[1]??'')==='create'){
    $run=bin2hex(random_bytes(8));$email='browser-'.$run.'@day18.invalid';$password=bin2hex(random_bytes(20));$q=$pdo->prepare('INSERT INTO denors_admin_users (email,password_hash,role,created_at) VALUES (?,?,?,UTC_TIMESTAMP())');$q->execute([$email,password_hash($password,PASSWORD_BCRYPT,['cost'=>12]),'administrator']);$actor=(int)$pdo->lastInsertId();
    $pageKey=\Denors\Content\ContentRegistry::key('page','/about_us/');$layoutKey=\Denors\Content\ContentRegistry::key('layout','home');$saved=[];foreach(['page'=>$pageKey,'layout'=>$layoutKey] as $kind=>$key)$saved[]=[$kind,$key,$store->record($kind,$key)];
    $file=$root.'/storage/import/admin-content-fixture-'.$run.'.json';$data=['id'=>$actor,'email'=>$email,'password'=>$password,'run'=>$run,'pageKey'=>$pageKey,'layoutKey'=>$layoutKey,'version'=>(int)($store->record('page',$pageKey)['version']??0),'saved'=>$saved];
    if(file_put_contents($file,json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),LOCK_EX)===false)throw new RuntimeException('Private fixture file failed.');chmod($file,0600);echo $file;exit;
}
$file=realpath($argv[2]??'');$allowed=realpath($root.'/storage/import');if(!$file||!$allowed||dirname($file)!==$allowed||!preg_match('/\Aadmin-content-fixture-[a-f0-9]{16}\.json\z/',basename($file)))throw new RuntimeException('Invalid fixture path.');
$data=json_decode(file_get_contents($file),true,flags:JSON_THROW_ON_ERROR);if(!str_ends_with($data['email'],'@day18.invalid'))throw new RuntimeException('Fixture identity mismatch.');
if(($argv[1]??'')==='role'){
    $role=$argv[3]??'';if(!in_array($role,['administrator','editor','manager'],true))throw new RuntimeException('Invalid role.');$q=$pdo->prepare('UPDATE denors_admin_users SET role=? WHERE id=? AND email=?');$q->execute([$role,$data['id'],$data['email']]);exit;
}
if(($argv[1]??'')!=='cleanup')throw new RuntimeException('create|role|cleanup required.');
$pdo->beginTransaction();try{
    $q=$pdo->prepare('DELETE FROM denors_content_records WHERE actor_id=?');$q->execute([$data['id']]);
    foreach($data['saved'] as [$kind,$key,$record]){$q=$pdo->prepare('DELETE FROM denors_content_records WHERE content_kind=? AND content_key=?');$q->execute([$kind,$key]);if($record){$q=$pdo->prepare('INSERT INTO denors_content_records (content_kind,content_key,draft_json,published_json,version,actor_id,updated_at,published_at) VALUES (?,?,?,?,?,?,?,?)');$q->execute(array_values($record));}}
    $q=$pdo->prepare('DELETE FROM denors_content_revisions WHERE actor_id=?');$q->execute([$data['id']]);$q=$pdo->prepare('DELETE FROM denors_admin_users WHERE id=? AND email=?');$q->execute([$data['id'],$data['email']]);
    $q=$pdo->prepare('DELETE FROM denors_admin_login_limits WHERE bucket=?');foreach(['email:'.$data['email'],'pair:127.0.0.1|'.$data['email']] as $key)$q->execute([hash('sha256',$key)]);
    $pdo->commit();unlink($file);echo "Local content fixture restored; security audit retained.\n";
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
