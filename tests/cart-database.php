<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/autoload.php';
use Denors\Commerce\{Cart,CartFlow,OrderRepository,SessionStore};
$env=\Denors\Support\Environment::load(dirname(__DIR__).'/.env');
if(!in_array($env->get('APP_ENV','staging'),['local','staging'],true))throw new RuntimeException('Local/staging only.');
$pdo=\Denors\Import\CatalogDatabase::connect($env);
$session=new class implements SessionStore {
    public array $data=[];
    public function get(string $key,mixed $default=null):mixed{return $this->data[$key]??$default;}
    public function set(string $key,mixed $value):void{$this->data[$key]=$value;}
};
$orders=new OrderRepository($pdo);$flow=new CartFlow($session,$orders);
$app=new \Denors\Application(dirname(__DIR__).'/resources/views',new \Denors\Import\ProductRepository($pdo),'http://127.0.0.1:8108',$flow);
$checks=0;$keys=[];
$check=static function(bool $ok)use(&$checks):void{if(!$ok)throw new RuntimeException('Commerce DB assertion failed at '.($checks+1));++$checks;};
$hash=static function()use($pdo):string{$data=[];foreach(['denors_products','denors_product_categories','denors_categories','denors_images','denors_product_images'] as $table)$data[$table]=$pdo->query('SELECT * FROM '.$table)->fetchAll(PDO::FETCH_ASSOC);return hash('sha256',serialize($data));};
$before=$hash();$orderCount=(int)$pdo->query('SELECT COUNT(*) FROM denors_orders')->fetchColumn();
$priced=$pdo->query("SELECT source_id,price_kopecks FROM denors_products WHERE price_kopecks IS NOT NULL AND stock_status<>'outofstock' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$unknown=$pdo->query("SELECT source_id FROM denors_products WHERE price_kopecks IS NULL AND stock_status<>'outofstock' LIMIT 1")->fetchColumn();
if(!$priced||!$unknown)throw new RuntimeException('Real priced and unpriced products required.');
$id=(string)$priced['source_id'];$nullId=(string)$unknown;$csrf=$flow->token();
$change=static fn(array $p)=>$app->handle('POST','/cart/',$p+['csrf'=>$csrf,'action'=>'add','product_id'=>$id,'quantity'=>'1']);
try{
    $check($app->handle('GET','/shop/')->status===200);
    $check($app->handle('HEAD','/shop/')->status===200);
    $check($app->handle('GET','/cart/')->status===200);
    $check($app->handle('GET','/checkout/')->status===303);
    $check($app->handle('GET','/order-received/')->status===404);
    $check($change(['csrf'=>'bad'])->status===403&&$flow->cart()===[]);
    $check($change(['quantity'=>[]])->status===422&&$flow->cart()===[]);
    $check($change(['quantity'=>'2','price_kopecks'=>'1'])->status===303);
    $check($change([])->status===303&&$flow->cart()[(int)$id]===3);
    $check($flow->summary()['known_total_kopecks']===(int)$priced['price_kopecks']*3);
    $check($change(['product_id'=>$nullId])->status===303&&$flow->summary()['price_pending']);
    $check($change(['product_id'=>'9999999999'])->status===422);
    $out=$pdo->query("SELECT source_id FROM denors_products WHERE stock_status='outofstock' LIMIT 1")->fetchColumn();
    if($out)$check($change(['product_id'=>(string)$out])->status===422);
    $check($change(['action'=>'update','quantity'=>'4'])->status===303&&$flow->cart()[(int)$id]===4);
    $data=$flow->checkout();$keys[]=$data['submission_key'];
    $post=['csrf'=>$csrf,'submission_key'=>$data['submission_key'],'snapshot'=>$data['snapshot'],'name'=>'Тест День 12','phone'=>'+70000000001','email'=>'test@example.test','comment'=>'<script>test</script>','consent'=>'1','website'=>''];
    $bad=$app->handle('POST','/checkout/',array_replace($post,['name'=>'<img src=x onerror=alert(1)>']));
    $check($bad->status===422&&str_contains($bad->body,'&lt;img')&&!str_contains($bad->body,'value="<img'));
    $check($app->handle('POST','/checkout/',array_replace($post,['csrf'=>'bad']))->status===403);
    $check($app->handle('POST','/checkout/',array_replace($post,['snapshot'=>str_repeat('a',64)]))->status===422);
    $check($app->handle('POST','/checkout/',$post)->status===303&&$flow->cart()===[]);
    $check($app->handle('GET','/order-received/')->status===200);
    $other=clone $session;$other->data=[];
    $otherFlow=new CartFlow($other,$orders);
    $check($otherFlow->receipt()===null&&$otherFlow->cart()===[]);
    $off=new \Denors\Application(dirname(__DIR__).'/resources/views',new \Denors\Import\ProductRepository($pdo));
    $check($off->handle('GET','/cart/')->status===404);
    $receipt=$flow->receipt();$check($receipt['price_pending']==1&&$receipt['known_total_kopecks']===(int)$priced['price_kopecks']*4);
    $check(!isset($receipt['phone'])&&!isset($receipt['email'])&&!isset($receipt['customer_name']));
    $check($app->handle('POST','/checkout/',$post)->status===303);
    $check((int)$pdo->query('SELECT COUNT(*) FROM denors_orders')->fetchColumn()===$orderCount+1);
    $change([]);$check($app->handle('POST','/checkout/',$post)->status===303&&$flow->cart()[(int)$id]===1);
    $data=$flow->checkout();$keys[]=$data['submission_key'];
    $failed=false;try{$orders->place($flow->cart(),Cart::customer($post),$data['submission_key'],str_repeat('b',64));}catch(InvalidArgumentException){$failed=true;}$check($failed&&!$pdo->inTransaction());
    $session->data['order_times']=array_fill(0,5,time());
    $check($app->handle('POST','/checkout/',array_replace($post,['submission_key'=>$data['submission_key'],'snapshot'=>$data['snapshot']]))->status===422);
    $check($change(['action'=>'remove'])->status===303&&$flow->cart()===[]);
    $check($before===$hash());
    $check($app->handle('PUT','/cart/')->status===405);
    $check(str_contains($app->handle('GET','/cart/')->headers['X-Robots-Tag'],'noindex'));
}finally{
    foreach($keys as $key){$q=$pdo->prepare("DELETE FROM denors_orders WHERE submission_key=? AND status='test_new'");$q->execute([$key]);}
}
$check((int)$pdo->query('SELECT COUNT(*) FROM denors_orders')->fetchColumn()===$orderCount);
echo "PASS: $checks cart/order database and route checks; test orders removed, catalog unchanged.\n";
