<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/autoload.php';
use Denors\Admin\{AdminAuth,SeoEditor};
use Denors\Seo\{SeoMetadata,SeoStore,SeoRegistry};
use Denors\Commerce\ValidationException;
$checks=0;$check=static function(bool $ok,string $label)use(&$checks){if(!$ok)throw new RuntimeException('FAIL: '.$label);++$checks;};
$auth=(new ReflectionClass(AdminAuth::class))->newInstanceWithoutConstructor();
foreach(['administrator','editor','manager'] as $role){foreach(['seo.read','seo.write','seo.publish'] as $permission)$check($auth->allowed(['role'=>$role],$permission)===($permission==='seo.publish'?$role==='administrator':$role!=='manager'),'role '.$role.' '.$permission);}
$check(!$auth->allowed(['role'=>'unknown'],'seo.read'),'unknown role');
$data=['title'=>'Уникальный title','description'=>'Уникальное описание','body_text'=>"## Раздел\n\nТекст <script>bad()</script>"];
$check(SeoEditor::fields($data,true)===$data,'plain blocks');
foreach([['title'=>''],['description'=>''],['title'=>[]],['description'=>"a\nb"],['title'=>'<tag>'],['canonical'=>'https://example.test/'],['path'=>'/new/'],['redirect'=>'/'],['robots'=>'index'],['body_text'=>'##']] as $bad){try{SeoEditor::fields(array_replace($data,$bad),true);throw new RuntimeException('Invalid metadata accepted.');}catch(ValidationException){++$checks;}}
$check(SeoEditor::fields(['title'=>'','description'=>'','body_text'=>''],false)['title']==='','empty draft allowed');
$check(SeoRegistry::normalized('  Пример   ТЕКСТ  ')==='пример текст','normalized duplicate key');
$check(SeoStore::key('/old_URL/')!==SeoStore::key('/old_url/'),'case preserved');
$resolved=SeoMetadata::resolve([],'https://denors.ru/old_URL/','Исходный',null);$check($resolved['title']==='Исходный'&&$resolved['description']===null&&!$resolved['overridden'],'source defaults unchanged');
$check((new \Denors\Application(dirname(__DIR__).'/resources/views'))->handle('GET','/admin/seo/')->status===404,'disabled by default');
echo "PASS: $checks SEO permission/validation/URL/default checks.\n";
