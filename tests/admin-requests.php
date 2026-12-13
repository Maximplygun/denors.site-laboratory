<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/autoload.php';
use Denors\Admin\{AdminAuth,AdminSession,AdminRepository,ContactSettings,RequestDesk};
use Denors\Commerce\ValidationException;
$checks=0;$check=static function(bool $ok,string $label)use(&$checks){if(!$ok)throw new RuntimeException('FAIL: '.$label);++$checks;};
$auth=(new ReflectionClass(AdminAuth::class))->newInstanceWithoutConstructor();
foreach(['administrator','manager','editor'] as $role){
    $check($auth->allowed(['role'=>$role],'requests.read')===($role!=='editor'),'PII read role '.$role);
    $check($auth->allowed(['role'=>$role],'requests.write')===($role!=='editor'),'workflow role '.$role);
    $check($auth->allowed(['role'=>$role],'contacts.write')===($role==='administrator'),'contact role '.$role);
}
$check(!$auth->allowed(['role'=>'unknown'],'requests.read'),'unknown role denied');
$fields=['phone1'=>'+79493731846','phone2'=>'','email'=>'sale@denors.ru','telegram'=>'','max'=>'','vk'=>'','mobile_panel'=>'1'];
$check(ContactSettings::fields($fields)['mobile_panel']===true,'panel bool');
$check(ContactSettings::fields(array_replace($fields,['mobile_panel'=>'0']))['mobile_panel']===false,'panel off');
foreach([['phone1'=>'123'],['email'=>'bad'],['telegram'=>'javascript:alert(1)'],['max'=>'http://example.test/'],['vk'=>'https://user:pass@example.test/'],['mobile_panel'=>[]],['phone1'=>[]]] as $bad){
    try{ContactSettings::fields(array_replace($fields,$bad));throw new RuntimeException('Invalid settings accepted.');}catch(ValidationException){++$checks;}
}
try{ContactSettings::fields([]);throw new RuntimeException('No channel accepted.');}catch(ValidationException){++$checks;}
$check(RequestDesk::version('0')===0&&RequestDesk::version('32')===32,'versions');
foreach([null,[],1,'-1','1 OR 1','000','1000000000'] as $bad){try{RequestDesk::version($bad);throw new RuntimeException('Bad version accepted.');}catch(ValidationException){++$checks;}}
$check(RequestDesk::text(['note'=>"Пример\n<script>текст</script>"],'note',100)!=='','markup retained as text');
try{RequestDesk::text(['note'=>"a\0b"],'note',100);throw new RuntimeException('Control accepted.');}catch(ValidationException){++$checks;}
$check((new \Denors\Application(dirname(__DIR__).'/resources/views'))->handle('GET','/admin/requests/')->status===404,'disabled by default');
echo "PASS: $checks request permissions/settings/validation checks.\n";
