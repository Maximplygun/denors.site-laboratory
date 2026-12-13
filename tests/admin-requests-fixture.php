<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__).'/bootstrap/autoload.php';
$root=dirname(__DIR__);$env=\Denors\Support\Environment::load($root.'/.env');
if($env->get('APP_ENV')!=='local'||$env->get('DENORS_DB_NAME')!=='denors_local')throw new RuntimeException('Request browser fixture: denors_local only.');
$pdo=\Denors\Import\CatalogDatabase::connect($env);
if(($argv[1]??'')==='create'){
    $run=bin2hex(random_bytes(8));$email='browser-'.$run.'@day19.invalid';$password=bin2hex(random_bytes(20));
    $q=$pdo->prepare('INSERT INTO denors_admin_users (email,password_hash,role,created_at) VALUES (?,?,?,UTC_TIMESTAMP())');$q->execute([$email,password_hash($password,PASSWORD_BCRYPT),'administrator']);$actor=(int)$pdo->lastInsertId();
    $backup=$pdo->query('SELECT * FROM denors_contact_settings WHERE id=1')->fetch(PDO::FETCH_ASSOC);
    $file=$root.'/storage/import/admin-requests-fixture-'.$run.'.json';$data=['id'=>$actor,'email'=>$email,'password'=>$password,'run'=>$run,'backup'=>$backup];
    if(file_put_contents($file,json_encode($data,JSON_THROW_ON_ERROR),LOCK_EX)===false)throw new RuntimeException('Fixture file failed.');chmod($file,0600);echo $file;exit;
}
$file=realpath($argv[2]??'');$allowed=realpath($root.'/storage/import');
if(!$file||!$allowed||dirname($file)!==$allowed||!preg_match('/\Aadmin-requests-fixture-[a-f0-9]{16}\.json\z/',basename($file)))throw new RuntimeException('Invalid fixture path.');
$data=json_decode(file_get_contents($file),true,flags:JSON_THROW_ON_ERROR);
if(!str_ends_with($data['email'],'@day19.invalid'))throw new RuntimeException('Fixture identity mismatch.');
if(($argv[1]??'')==='role'){
    $role=$argv[3]??'';if(!in_array($role,['administrator','editor','manager'],true))throw new RuntimeException('Invalid role.');
    $q=$pdo->prepare('UPDATE denors_admin_users SET role=? WHERE id=? AND email=?');$q->execute([$role,$data['id'],$data['email']]);exit;
}
if(($argv[1]??'')!=='cleanup')throw new RuntimeException('create|role|cleanup required.');
$pdo->beginTransaction();try{
    $q=$pdo->prepare('SELECT id FROM denors_inquiries WHERE actor_id=?');$q->execute([$data['id']]);
    foreach($q->fetchAll(PDO::FETCH_COLUMN) as $id){foreach(['denors_request_events','denors_request_workflow'] as $table){$delete=$pdo->prepare("DELETE FROM $table WHERE request_kind='inquiry' AND request_id=?");$delete->execute([$id]);}}
    $q=$pdo->prepare('DELETE FROM denors_inquiries WHERE actor_id=?');$q->execute([$data['id']]);
    $pdo->exec('DELETE FROM denors_contact_settings WHERE id=1');if($data['backup']){$q=$pdo->prepare('INSERT INTO denors_contact_settings (id,settings_json,version,actor_id,updated_at) VALUES (?,?,?,?,?)');$q->execute(array_values($data['backup']));}
    $q=$pdo->prepare('DELETE FROM denors_contact_revisions WHERE actor_id=?');$q->execute([$data['id']]);
    $q=$pdo->prepare('DELETE FROM denors_admin_users WHERE id=? AND email=?');$q->execute([$data['id'],$data['email']]);
    $q=$pdo->prepare('DELETE FROM denors_admin_login_limits WHERE bucket=?');foreach(['email:'.$data['email'],'pair:127.0.0.1|'.$data['email']] as $bucket)$q->execute([hash('sha256',$bucket)]);
    $pdo->commit();unlink($file);echo "Local request browser fixtures removed; settings restored; audit retained.\n";
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
