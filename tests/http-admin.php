<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/autoload.php';
$root=dirname(__DIR__);$base=$argv[1]??'http://127.0.0.1:8118';
if(!preg_match('~\Ahttp://127\.0\.0\.1:[0-9]+\z~',$base))throw new RuntimeException('Local server only.');
$env=\Denors\Support\Environment::load($root.'/.env');if($env->get('APP_ENV')!=='local')throw new RuntimeException('Local only.');
$pdo=\Denors\Import\CatalogDatabase::connect($env);$email='http-'.bin2hex(random_bytes(8)).'@day16.invalid';$password=bin2hex(random_bytes(20));
$q=$pdo->prepare('INSERT INTO denors_admin_users (email,password_hash,role,created_at) VALUES (?,?,?,UTC_TIMESTAMP())');$q->execute([$email,password_hash($password,PASSWORD_BCRYPT,['cost'=>12]),'administrator']);$id=(int)$pdo->lastInsertId();
$curl=curl_init();curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEFILE=>'',CURLOPT_TIMEOUT=>20,CURLOPT_HEADER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'']);
$checks=0;$check=static function(bool $ok,string $label)use(&$checks){if(!$ok)throw new RuntimeException('FAIL: '.$label);++$checks;};
$request=static function(string $path,?array $post=null)use($curl,$base):array{
    curl_setopt_array($curl,[CURLOPT_URL=>$base.$path,CURLOPT_POST=>$post!==null,CURLOPT_POSTFIELDS=>$post===null?null:http_build_query($post)]);
    // Setting POSTFIELDS can switch the method; make the intended method explicit.
    curl_setopt($curl,CURLOPT_CUSTOMREQUEST,$post===null?'GET':'POST');
    $raw=curl_exec($curl);if($raw===false)throw new RuntimeException('HTTP failed.');$size=curl_getinfo($curl,CURLINFO_HEADER_SIZE);
    return [curl_getinfo($curl,CURLINFO_RESPONSE_CODE),substr($raw,0,$size),substr($raw,$size)];
};
$token=static function(string $body):string{if(!preg_match('/name="csrf" value="([a-f0-9]{64})"/',$body,$m))throw new RuntimeException('No CSRF.');return $m[1];};
$cookie=static function(string $name)use($curl):?string{foreach(curl_getinfo($curl,CURLINFO_COOKIELIST) as $line){$p=explode("\t",$line);if(($p[5]??null)===$name)return $p[6];}return null;};
try{
    [$status,$headers,$body]=$request('/product/kontroller-stemax-fx210/');$csrf=$token($body);preg_match('/name="product_id" value="([0-9]+)"/',$body,$match);$product=$match[1];
    $storeCookie=$cookie('DENORSSESSID');
    $request('/cart/',['csrf'=>$csrf,'action'=>'add','product_id'=>$product,'quantity'=>'2']);
    [$status,$headers,$body]=$request('/admin/login/');$before=$cookie('DENORSADMIN');$loginCsrf=$token($body);
    $check($status===200&&str_contains($headers,'path=/admin/')&&str_contains($headers,'HttpOnly')&&str_contains($headers,'SameSite=Strict'),'separate scoped HttpOnly strict cookie');
    $check($before!==null&&$before!==$storeCookie,'independent admin session');
    [$status]=$request('/admin/login/',['csrf'=>'bad','email'=>$email,'password'=>$password]);$check($status===403,'HTTP login CSRF');
    [$status,$headers]=$request('/admin/login/',['csrf'=>$loginCsrf,'email'=>$email,'password'=>$password,'role'=>'manager']);
    $check($status===303&&str_contains($headers,'Location: /admin/'),'HTTP successful login');
    $check($cookie('DENORSADMIN')!==$before,'real session ID changes after login');
    $check($cookie('DENORSSESSID')===$storeCookie,'store session cookie unchanged');
    [$status,$headers,$body]=$request('/admin/');$check($status===200&&str_contains($body,'Администратор'),'server role ignores client submitted role');$adminCsrf=$token($body);
    $check($adminCsrf!==$loginCsrf&&str_contains($headers,'no-store')&&str_contains($headers,'noindex'),'CSRF rotation and private headers');
    [$status]=$request('/admin/security/');$check($status===200,'HTTP administrator audit');
    $pdo->exec("UPDATE denors_admin_users SET role='manager' WHERE id=".$id);
    [$status,$headers,$body]=$request('/admin/security/');$check($status===403&&!str_contains($body,'login_succeeded'),'HTTP direct role bypass denied');
    [$status]=$request('/admin/logout/',['csrf'=>'bad']);$check($status===403,'HTTP logout CSRF');
    [$status]=$request('/admin/');$check($status===200,'failed logout keeps session');
    [$status]=$request('/admin/logout/',['csrf'=>$adminCsrf]);$check($status===303,'HTTP valid logout');
    [$status,$headers]=$request('/admin/');$check($status===303&&str_contains($headers,'/admin/login/'),'protected page inaccessible after logout');
    [$status,$headers,$body]=$request('/cart/');$check($status===200&&str_contains($body,'name="quantity" value="2"'),'cart preserved after admin login and logout');
    $request('/cart/',['csrf'=>$token($body),'action'=>'remove','product_id'=>$product]);
    [$status,$headers,$body]=$request('/admin/login/');$check(!str_contains($body,$password)&&!str_contains($body,'password_hash'),'no credentials reflected');
}finally{
    $q=$pdo->prepare('DELETE FROM denors_admin_users WHERE id=? AND email=?');$q->execute([$id,$email]);
    $q=$pdo->prepare('DELETE FROM denors_admin_login_limits WHERE bucket=?');foreach(['email:'.$email,'pair:127.0.0.1|'.$email] as $key)$q->execute([hash('sha256',$key)]);
    curl_close($curl);
}
echo "PASS: $checks live HTTP admin/cookie/session/role/cart isolation checks. Test account removed; audit retained.\n";
