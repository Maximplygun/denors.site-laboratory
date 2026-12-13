<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/autoload.php';
use Denors\Admin\{AdminSession,AdminAuth,AdminRepository};
$root=dirname(__DIR__);$env=\Denors\Support\Environment::load($root.'/.env');
if(!in_array($env->get('APP_ENV','staging'),['local','staging'],true))throw new RuntimeException('Local/staging only.');
$pdo=\Denors\Import\CatalogDatabase::connect($env);
$session=new class extends AdminSession {
    public array $data=[];public int $rotations=0;
    public function __construct(){}
    public function get(string $key,mixed $default=null):mixed{return $this->data[$key]??$default;}
    public function set(string $key,mixed $value):void{$this->data[$key]=$value;}
    public function rotate():void{++$this->rotations;}
    public function clear():void{$this->data=[];$this->rotate();}
};
$repository=new AdminRepository($pdo);$auth=new AdminAuth($session,$repository);
$app=new \Denors\Application($root.'/resources/views',admin:$auth);
$checks=0;$check=static function(bool $ok,string $label)use(&$checks){if(!$ok)throw new RuntimeException('FAIL: '.$label);++$checks;};
$run=bin2hex(random_bytes(8));$email='test-'.$run.'@day16.invalid';$password=bin2hex(random_bytes(18));$ip='test-'.$run;
$hash=password_hash($password,PASSWORD_BCRYPT,['cost'=>12]);$id=null;
$catalogHash=static function()use($pdo){$data=[];foreach(['denors_products','denors_categories','denors_orders','denors_estimates'] as $table)$data[$table]=$pdo->query('SELECT * FROM '.$table)->fetchAll(PDO::FETCH_ASSOC);return hash('sha256',serialize($data));};
$before=$catalogHash();
try{
    $q=$pdo->prepare('INSERT INTO denors_admin_users (email,password_hash,role,created_at) VALUES (?,?,?,UTC_TIMESTAMP())');$q->execute([$email,$hash,'administrator']);$id=(int)$pdo->lastInsertId();
    $check((new \Denors\Application($root.'/resources/views'))->handle('GET','/admin/')->status===404,'disabled flag omits admin routes');
    $check($app->handle('GET','/admin/')->headers['Location']==='/admin/login/','guest panel redirects to login');
    $check($app->handle('GET','/admin/security/')->headers['Location']==='/admin/login/','guest audit protected');
    $login=$app->handle('GET','/admin/login/');$check($login->status===200&&str_contains($login->body,'autocomplete="current-password"'),'login rendered');
    $check(str_contains($login->headers['Content-Security-Policy'],"frame-ancestors 'none'")&&$login->headers['X-Frame-Options']==='DENY','admin CSP and frame denial');
    $check($login->headers['Cache-Control']==='no-store'&&str_contains($login->headers['X-Robots-Tag'],'noindex'),'private response headers');
    $check($app->handle('POST','/admin/login/',['csrf'=>'bad','email'=>$email,'password'=>$password])->status===403&&$auth->user()===null,'login CSRF cannot authenticate');
    $csrf=$auth->token();$check($auth->validToken($csrf)&&!$auth->validToken([]),'CSRF type and token comparison');
    $check($auth->login($email,'wrong',$ip)===422,'wrong password rejected');
    $check($auth->login('absent-'.$email,'wrong',$ip)===422,'unknown account same status');
    $check($auth->login($email,$password,$ip)===303,'correct login');
    $check($session->rotations===1&&!$auth->validToken($csrf),'session and CSRF rotate on login');
    $check($auth->user()['id']===$id,'authenticated identity from database');
    $check($app->handle('GET','/admin/')->status===200,'authenticated panel');
    $check($app->handle('GET','/admin/security/')->status===200,'administrator audit allowed');
    $check(!$auth->allowed($auth->user(),'products.write'),'unimplemented permission denied by default');
    $check($app->handle('POST','/admin/security/',[])->status===405,'audit has no mutation route');
    $check($app->handle('GET','/admin/logout/')->status===405,'GET never logs out');
    $check($app->handle('POST','/admin/logout/',['csrf'=>'bad'])->status===403&&$auth->user()!==null,'logout CSRF retains session');
    foreach(['editor','manager'] as $role){
        $q=$pdo->prepare('UPDATE denors_admin_users SET role=? WHERE id=?');$q->execute([$role,$id]);
        $check($app->handle('GET','/admin/')->status===200,'role panel '.$role);
        $check($app->handle('GET','/admin/security/')->status===403,'direct audit URL denied '.$role);
    }
    $pdo->exec("UPDATE denors_admin_users SET role='unexpected' WHERE id=".$id);
    $check($auth->user()===null,'unknown role revokes session');
    $pdo->exec("UPDATE denors_admin_users SET role='administrator' WHERE id=".$id);
    $auth->login($email,$password,$ip);
    $session->data['seen_at']=time()-1800;
    $check($auth->user()===null,'idle expiry');
    $auth->login($email,$password,$ip.'-expiry');$session->data['login_at']=time()-28800;
    $check($auth->user()===null,'absolute expiry');
    $auth->login($email,$password,$ip.'-version');$pdo->exec('UPDATE denors_admin_users SET auth_version=auth_version+1 WHERE id='.$id);
    $check($auth->user()===null,'version change revokes old session');
    $auth->login($email,$password,$ip.'-disable');$pdo->exec('UPDATE denors_admin_users SET active=0 WHERE id='.$id);
    $check($auth->user()===null,'disabled user invalidates existing session');
    $check($auth->login($email,$password,$ip.'-disabled')===422,'disabled user cannot log in');
    $pdo->exec('UPDATE denors_admin_users SET active=1 WHERE id='.$id);
    // Independent bucket tests avoid throttling the account under test.
    for($i=0;$i<5;$i++)$check($repository->attempt('limit-'.$run,5,1000),'allowed bucket attempt');
    $check(!$repository->attempt('limit-'.$run,5,1000),'bucket blocks sixth attempt');
    $check($repository->attempt('limit-'.$run,5,1900),'expired bucket resets');
    for($i=0;$i<5;$i++)$check($auth->login('limited-'.$email,'wrong',$ip.'-limit')===422,'limited unknown identity generic failure');
    $check($auth->login('limited-'.$email,'wrong',$ip.'-limit')===429,'auth service enforces shared pair limit');
    $auth->login($email,$password,$ip.'-logout');
    $response=$app->handle('POST','/admin/logout/',['csrf'=>$auth->token()]);
    $check($response->status===303&&$auth->user()===null,'valid POST logout');
    $check($app->handle('POST','/admin/login/',['csrf'=>$auth->token(),'email'=>[],'password'=>[]])->status===422,'malformed login handled');
    $check($catalogHash()===$before,'catalog orders and estimates unchanged');
}finally{
    if($id){$q=$pdo->prepare('DELETE FROM denors_admin_users WHERE id=? AND email=?');$q->execute([$id,$email]);}
    // Security audit is deliberately append-only; do not delete concurrent events.
    $keys=['limit-'.$run,'ip:'.$ip,'pair:'.$ip.'|'.$email,'pair:'.$ip.'|absent-'.$email,'email:'.$email,'email:absent-'.$email,'ip:'.$ip.'-limit','pair:'.$ip.'-limit|limited-'.$email,'email:limited-'.$email];
    foreach(['-expiry','-version','-disable','-disabled','-logout'] as $suffix){$keys[]='ip:'.$ip.$suffix;$keys[]='pair:'.$ip.$suffix.'|'.$email;}
    $q=$pdo->prepare('DELETE FROM denors_admin_login_limits WHERE bucket=?');foreach($keys as $key)$q->execute([hash('sha256',$key)]);
}
echo "PASS: $checks admin authentication/session/role/CSRF/database checks. Test account removed; security audit retained.\n";
