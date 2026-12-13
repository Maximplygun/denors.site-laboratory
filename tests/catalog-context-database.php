<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/autoload.php';
$root=dirname(__DIR__);$env=\Denors\Support\Environment::load($root.'/.env');if($env->get('APP_ENV')!=='local'||$env->get('DENORS_DB_NAME')!=='denors_local')throw new RuntimeException('Mutating context regression: denors_local only.');
$pdo=\Denors\Import\CatalogDatabase::connect($env);$repo=new \Denors\Import\ProductRepository($pdo);$session=new class implements \Denors\Commerce\SessionStore{public array $data=['cart'=>[999999=>2]];public function get(string $key,mixed $default=null):mixed{return $this->data[$key]??$default;}public function set(string $key,mixed $value):void{$this->data[$key]=$value;}};
$flow=new \Denors\Estimate\EstimateFlow($session,new \Denors\Estimate\EstimateRepository($pdo),require $root.'/config/estimate-services.php');$app=new \Denors\Application($root.'/resources/views',$repo,estimates:$flow);$id=(int)$pdo->query("SELECT source_id FROM denors_products WHERE stock_status<>'outofstock' LIMIT 1")->fetchColumn();$category=$repo->categories()[0];$checks=0;
$check=static function(bool $ok,string $label)use(&$checks){if(!$ok)throw new RuntimeException('FAIL: '.$label);++$checks;};
try{
    $flow->change(['product_id'=>(string)$id,'quantity'=>'1','action'=>'add']);$summary=$flow->summary();
    $post=['csrf'=>$summary['csrf'],'submission_key'=>$summary['submission_key'],'snapshot'=>$summary['snapshot'],'action'=>'submit','name'=>'Контекст каталога','phone'=>'+79490000000','email'=>'catalog-test@example.invalid','comment'=>'Локальная проверка контекста','consent'=>'1','object_type'=>'Тестовый объект','object_details'=>'Параметры объекта','services'=>['installation'],'catalog_service'=>'installation','catalog_category'=>$category['key']];
    $bad=$app->handle('POST','/estimate/',array_replace($post,['catalog_category'=>'unknown']));$check($bad->status===422&&$flow->receipt()===null,'forged category refused before submission');
    $response=$app->handle('POST','/estimate/',$post);$check($response->status===303,'existing estimate endpoint submits');
    $receipt=$flow->receipt();$check($receipt!==null&&$receipt['snapshot']['object']['catalog_context']['category_key']===$category['key']&&$receipt['snapshot']['object']['catalog_context']['source_path']===$category['original_path']&&$receipt['snapshot']['object']['object_details']==='Параметры объекта','validated category ID/path saved without changing customer text');
    $check($receipt['snapshot']['services'][0]['id']==='installation'&&$receipt['snapshot']['services'][0]['price_kopecks']===null,'confirmed service, unknown tariff retained');
    $check($session->get('cart')===[999999=>2],'cart independent');
    $check($receipt['status']==='test_new','test mode retained');
    echo "PASS: $checks catalog-context estimate/validation/isolation checks. Test estimate removed.\n";
}finally{$token=$session->get('estimate_receipt');if(is_string($token)){$q=$pdo->prepare('DELETE FROM denors_estimates WHERE public_token=?');$q->execute([$token]);}}
