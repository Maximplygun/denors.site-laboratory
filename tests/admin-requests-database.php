<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/autoload.php';
use Denors\Admin\{AdminAuth,AdminSession,AdminRepository,RequestDesk,ContactSettings};
use Denors\Support\ContactChannels;
$root=dirname(__DIR__);$env=\Denors\Support\Environment::load($root.'/.env');
if($env->get('APP_ENV')!=='local'||$env->get('DENORS_DB_NAME')!=='denors_local')throw new RuntimeException('Mutating tests: denors_local only.');
$pdo=\Denors\Import\CatalogDatabase::connect($env);$desk=new RequestDesk($pdo);$settings=new ContactSettings($pdo,ContactChannels::defaults());
$session=new class extends AdminSession{public array $data=[];public function __construct(){}public function get(string $key,mixed $default=null):mixed{return $this->data[$key]??$default;}public function set(string $key,mixed $value):void{$this->data[$key]=$value;}public function clear():void{$this->data=[];}};
$run=bin2hex(random_bytes(6));$q=$pdo->prepare('INSERT INTO denors_admin_users (email,password_hash,role,created_at) VALUES (?,?,?,UTC_TIMESTAMP())');$q->execute(['requests-'.$run.'@day19.invalid',password_hash(bin2hex(random_bytes(16)),PASSWORD_BCRYPT),'administrator']);$actor=(int)$pdo->lastInsertId();
$session->data=['user_id'=>$actor,'version'=>1,'login_at'=>time(),'seen_at'=>time()];$auth=new AdminAuth($session,new AdminRepository($pdo));
$app=static fn()=>new \Denors\Application($root.'/resources/views',admin:$auth,requestDesk:$desk,contactSettings:$settings);
$send=static fn($url,$post)=>$app()->handle('POST',$url,$post+['csrf'=>$auth->token()]);
$check=static function(bool $ok,string $label)use(&$checks){if(!$ok)throw new RuntimeException('FAIL: '.$label);++$checks;};$checks=0;
$role=static function(string $role)use($pdo,$actor){$q=$pdo->prepare('UPDATE denors_admin_users SET role=? WHERE id=?');$q->execute([$role,$actor]);};
$hash=static fn()=>hash('sha256',serialize([$pdo->query('SELECT * FROM denors_products')->fetchAll(),$pdo->query('SELECT * FROM denors_categories')->fetchAll()]));$catalogBefore=$hash();
$backup=$pdo->query('SELECT * FROM denors_contact_settings WHERE id=1')->fetch(PDO::FETCH_ASSOC);$inquiry=null;$ids=[];
$items=[['source_id'=>123,'name'=>'Снимок '.$run,'sku'=>'SKU','quantity'=>2,'price_kopecks'=>12345,'original_path'=>'/unchanged/','stock_status'=>'instock'],['source_id'=>124,'name'=>'Без цены','sku'=>'NULL','quantity'=>1,'price_kopecks'=>null,'original_path'=>'/unchanged-null/','stock_status'=>'instock']];
try{
    foreach(['order'=>'denors_orders','estimate'=>'denors_estimates'] as $kind=>$table){
        $column=$kind==='order'?'items_json':'snapshot_json';$snapshot=$kind==='order'?$items:['items'=>$items,'services'=>[['id'=>'installation','name'=>'Монтаж','price_kopecks'=>null]],'object'=>['object_type'=>'Тестовый объект','object_details'=>'PRIVATE-OBJECT-'.$run]];
        $q=$pdo->prepare("INSERT INTO $table (public_token,submission_key,customer_name,phone,email,comment,$column,known_total_kopecks,price_pending,status,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP())");$q->execute([bin2hex(random_bytes(32)),bin2hex(random_bytes(32)),'Тестовый клиент','+79490000000','test@day19.invalid','COMMENT-'.$run,json_encode($snapshot,JSON_UNESCAPED_UNICODE),24690,1,'test_new']);$ids[$kind]=(int)$pdo->lastInsertId();
    }
    $sourceHash=static function()use($pdo,$ids){$all=[];foreach(['order'=>'denors_orders','estimate'=>'denors_estimates'] as $kind=>$table){$q=$pdo->prepare('SELECT * FROM '.$table.' WHERE id=?');$q->execute([$ids[$kind]]);$all[]=$q->fetch();}return hash('sha256',serialize($all));};$before=$sourceHash();
    $check($app()->handle('GET','/admin/')->status===200,'dashboard');
    foreach($ids as $kind=>$id){
        $url='/admin/requests/?type='.$kind.'&id='.$id;$response=$app()->handle('GET',$url);
        $check($response->status===200&&str_contains($response->body,'Снимок '.$run)&&str_contains($response->body,'Уточняется'),'saved snapshot and null price '.$kind);
        $check(str_contains($response->body,'Тестовая заявка')&&!str_contains($response->body,'public_token'),'test label and no tokens');
        $post=['version'=>'0','status'=>'in_progress','note'=>'PRIVATE-NOTE-'.$run.' <script>bad()</script>'];
        $check($app()->handle('POST',$url,$post+['csrf'=>'invalid'])->status===403,'CSRF before write');
        $check($desk->get($kind,$id)['version']===0,'CSRF no mutation');
        $check($send($url,$post)->status===303,'status and note saved');
        $check($send($url,$post)->status===409,'stale version conflict');
        $entry=$desk->get($kind,$id);$check($entry['version']===1&&count($entry['events'])===1&&$entry['workflow_status']==='in_progress','one atomic history');
        $response=$app()->handle('GET',$url);$check(str_contains($response->body,'&lt;script&gt;bad()')&&!str_contains($response->body,'<script>bad()'),'private note escaped');
        $check($send($url,['version'=>'1','status'=>'paid','note'=>'x'])->status===422,'no payment states');
        $check($send($url,['version'=>'1','status'=>'in_progress','note'=>''])->status===422,'no empty event');
    }
    $check($sourceHash()===$before,'original orders/estimates entirely unchanged');
    foreach(['order'=>'denors_orders','estimate'=>'denors_estimates'] as $kind=>$table){
        $q=$pdo->prepare('SELECT public_token FROM '.$table.' WHERE id=?');$q->execute([$ids[$kind]]);$token=$q->fetchColumn();
        $repository=$kind==='order'?new \Denors\Commerce\OrderRepository($pdo):new \Denors\Estimate\EstimateRepository($pdo);
        $receipt=$repository->receipt($token);$check(!isset($receipt['events'],$receipt['phone'],$receipt['customer_name'])&&!str_contains(json_encode($receipt),'PRIVATE-NOTE-'),'public receipt excludes private workflow '.$kind);
    }
    $estimate=$app()->handle('GET','/admin/requests/?type=estimate&id='.$ids['estimate']);$check(str_contains($estimate->body,'PRIVATE-OBJECT-'.$run)&&str_contains($estimate->body,'Индивидуальный расчёт'),'services and object');
    $check($app()->handle('GET','/admin/requests/?type=order&status=in_progress')->status===200,'filtered list');
    $check($app()->handle('GET','/admin/requests/?type=order&page=2')->status===200,'pagination');
    foreach(['?type[]=order','?type=orders','?id=-1','?page=0','?status=unknown','?id=999999999999999999','?type=order&new=1'] as $bad)$check($app()->handle('GET','/admin/requests/'.$bad)->status===404,'invalid address '.$bad);
    $role('editor');$check($app()->handle('GET','/admin/requests/')->status===403,'editor cannot read PII');
    $check($send('/admin/requests/?id='.$ids['order'],['version'=>'1','status'=>'completed','note'=>'x'])->status===403,'editor POST denied');
    try{$desk->update('order',$ids['order'],['version'=>'1','status'=>'completed','note'=>'x'],$actor);throw new RuntimeException('Editor service allowed.');}catch(UnexpectedValueException){++$checks;}
    if ($desk->webReady()) {
        $publicSession = new class implements \Denors\Commerce\SessionStore {
            public array $data=[];
            public function get(string $key,mixed $default=null):mixed{return $this->data[$key]??$default;}
            public function set(string $key,mixed $value):void{$this->data[$key]=$value;}
        };
        $controller = new \Denors\Controllers\ConsultationController($publicSession,$desk,new \Denors\Commerce\ProductSelection($pdo),'http://127.0.0.1');
        $public = new \Denors\Application($root.'/resources/views',consultation:$controller);
        $item = $pdo->query('SELECT source_id,name,sku,original_path FROM denors_products ORDER BY source_id LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        $webPost = $controller->form($item['original_path'].'?secret=hidden') + [
            'attempt'=>bin2hex(random_bytes(16)),'type'=>'product_question','product_id'=>(string)$item['source_id'],
            'name'=>'Тест '.$run, 'phone'=>'+7 (000) 000-00-01','comment'=>'<b>вопрос</b>', 'consent'=>'1',
        ];
        $sendWeb = static fn($fields=[])=>$public->handle('POST','/consultation/',$fields+$webPost);
        $check($sendWeb(['csrf'=>'bad'])->status===403,'web CSRF');
        foreach (['consent'=>'','name'=>'','phone'=>'1','email'=>'invalid','website'=>'spam','product_id'=>'0','type'=>'unknown'] as $field=>$bad) {
            $check($sendWeb([$field=>$bad])->status===422,'invalid '.$field);
        }
        $webKey=hash('sha256',$webPost['submission_key'].$webPost['attempt']);
        $check($sendWeb()->status===200 && $sendWeb()->status===200,'web save and retry');
        $webQuery=$pdo->prepare('SELECT id FROM denors_inquiries WHERE submission_key=?');
        $webQuery->execute([$webKey]);
        $webIds=$webQuery->fetchAll(PDO::FETCH_COLUMN);
        $check(count($webIds)===1,'unique request');
        $webId=(int)$webIds[0];
        $webUrl='/admin/requests/?type=inquiry&id='.$webId;
        $check($app()->handle('GET',$webUrl)->status===403,'editor cannot read web inquiry');
        $serviceForm=$controller->form('/uslugi/obuchenie-personala/?ref=test') + [
            'type'=>'service_question','service'=>'obuchenie-personala','attempt'=>bin2hex(random_bytes(16)),
        ];
        $serviceKey=hash('sha256',$serviceForm['submission_key'].$serviceForm['attempt']);
        $check($sendWeb(['service'=>'integratsiya-sistem']+$serviceForm)->status===422,'service must match signed source');
        $check($sendWeb($serviceForm)->status===200,'service consultation');
        $webQuery->execute([$serviceKey]);
        $serviceContext=$desk->get('inquiry',(int)$webQuery->fetchColumn())['web'];
        $check($serviceContext['service_id']==='obuchenie-personala' && $serviceContext['service']==='Обучение персонала','service name and id');
        $publicSession->data['consultation_times']=array_fill(0,5,time());
        $check($sendWeb(['attempt'=>bin2hex(random_bytes(16))])->status===429,'rate limit');
    }
    $role('manager');
    if (isset($webId)) {
        $webView=$app()->handle('GET',$webUrl);
        $check($webView->status===200 && str_contains($webView->body,'Вопрос по товару') && str_contains($webView->body,'&lt;b&gt;вопрос&lt;/b&gt;'),'manager sees escaped inquiry');
        $web=$desk->get('inquiry',$webId);
        $check($web['web']['product']['id']===(int)$item['source_id'] && $web['web']['product']['sku']===$item['sku'] && !str_contains($web['web']['source'],'secret='),'trusted context');
    }
    $check($app()->handle('GET','/admin/requests/')->status===200,'manager list');$check($app()->handle('GET','/admin/contact-settings/')->status===403,'manager contacts denied');
    $check($send('/admin/requests/?id='.$ids['order'],['version'=>'1','status'=>'waiting','note'=>'Менеджер'])->status===303,'manager processing');
    $post=['submission_key'=>bin2hex(random_bytes(32)),'customer_name'=>'Клиент обращения','phone'=>'','email'=>'','comment'=>'REQUEST-'.$run,'channel'=>'other','source_note'=>'Основание '.$run];
    $response=$send('/admin/requests/?type=inquiry&new=1',$post);$check($response->status===303,'manual inquiry');parse_str(parse_url($response->headers['Location'],PHP_URL_QUERY),$query);$inquiry=(int)$query['id'];
    $check($send('/admin/requests/?type=inquiry&new=1',$post)->headers['Location']===$response->headers['Location'],'duplicate submission idempotent');
    $check(count($desk->get('inquiry',$inquiry)['events'])===1,'one inquiry creation event');
    $check($send('/admin/requests/?type=inquiry&id='.$inquiry,['version'=>'0','status'=>'completed','note'=>'Обработано'])->status===303,'inquiry processed');
    $check($send('/admin/requests/?type=inquiry&new=1',array_replace($post,['source_note'=>'']))->status===422,'inquiry evidence required');
    $check($send('/admin/requests/?type=inquiry&new=1',array_replace($post,['submission_key'=>[]]))->status===422,'array submission key handled');
    $contacts=['version'=>(string)$settings->current()['version'],'phone1'=>'+79493731846','phone2'=>'','email'=>'sale@denors.ru','telegram'=>'','max'=>'','vk'=>'','mobile_panel'=>'0'];
    $check($send('/admin/contact-settings/',$contacts)->status===403,'manager contact POST denied');
    try{$settings->save($contacts,$actor);throw new RuntimeException('Manager settings allowed.');}catch(UnexpectedValueException){++$checks;}
    $role('administrator');$check($send('/admin/contact-settings/',$contacts)->status===303,'administrator settings');
    $check($send('/admin/contact-settings/',$contacts)->status===409,'settings stale version');
    $invalid=$contacts;$invalid['version']=(string)$settings->current()['version'];$invalid['telegram']='javascript:bad()';
    $check($send('/admin/contact-settings/',$invalid)->status===422,'unsafe contact rejected');
    $homeHtml=$app()->handle('GET','/')->body;$check(!str_contains($homeHtml,'class="mobile-bar"')&&str_contains($homeHtml,'mailto:sale@denors.ru'),'panel hidden, real contact remains');
    $check(!str_contains($homeHtml,'PRIVATE-NOTE-'.$run)&&!str_contains($homeHtml,'COMMENT-'.$run)&&!str_contains($homeHtml,'REQUEST-'.$run),'no PII/note on public home');
    $check($settings->history()[0]['actor_id']==$actor,'settings attributed history');
    $contacts['product_page']=['related_count'=>'2','show_help'=>'1','help_title'=>'Подбор оборудования'];
    $contacts['version']=(string)$settings->current()['version'];$contacts['mobile_panel']='1';$check($send('/admin/contact-settings/',$contacts)->status===303,'panel restored');
    $page=$settings->current()['values']['product_page'];
    $check($page['related_count']===2 && $page['show_help'] && !$page['show_banner'] && $page['help_title']==='Подбор оборудования','product page settings saved');
    $check(str_contains($app()->handle('GET','/')->body,'class="mobile-bar"'),'panel rendered');
    $check($hash()===$catalogBefore&&$sourceHash()===$before,'catalog/snapshots invariant');
    $session->clear();$check($app()->handle('GET','/admin/requests/')->status===303,'anonymous requests');$check($app()->handle('GET','/admin/contact-settings/')->status===303,'anonymous settings');
    echo "PASS: $checks local request workflow/PII/role/snapshot/settings checks. Fixtures removed; audit retained.\n";
 }finally{
    if(isset($serviceKey)) $pdo->prepare("DELETE FROM denors_inquiries WHERE submission_key=? AND channel='test_web'")->execute([$serviceKey]);
    if(isset($webKey)) $pdo->prepare("DELETE FROM denors_inquiries WHERE submission_key=? AND channel='test_web'")->execute([$webKey]);
    foreach($ids+($inquiry?['inquiry'=>$inquiry]:[]) as $kind=>$id){foreach(['denors_request_events','denors_request_workflow'] as $table){$q=$pdo->prepare('DELETE FROM '.$table.' WHERE request_kind=? AND request_id=?');$q->execute([$kind,$id]);}$table=match($kind){'order'=>'denors_orders','estimate'=>'denors_estimates',default=>'denors_inquiries'};$q=$pdo->prepare('DELETE FROM '.$table.' WHERE id=?');$q->execute([$id]);}
    $pdo->exec('DELETE FROM denors_contact_settings WHERE id=1');if($backup){$q=$pdo->prepare('INSERT INTO denors_contact_settings (id,settings_json,version,actor_id,updated_at) VALUES (?,?,?,?,?)');$q->execute(array_values($backup));}
    $q=$pdo->prepare('DELETE FROM denors_contact_revisions WHERE actor_id=?');$q->execute([$actor]);$q=$pdo->prepare('DELETE FROM denors_admin_users WHERE id=?');$q->execute([$actor]);
}
