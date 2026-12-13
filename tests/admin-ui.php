<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/autoload.php';
$root=dirname(__DIR__);$checks=0;$check=static function(bool $ok,string $label)use(&$checks){if(!$ok)throw new RuntimeException('FAIL: '.$label);++$checks;};
$ui=new \Denors\Admin\AdminUi();$ui->context('/admin/requests/?type=estimate');
$flags=['adminCatalogEnabled'=>true,'adminContentEnabled'=>true,'adminRequestsEnabled'=>true,'adminSeoEnabled'=>true];
foreach(['administrator','editor','manager'] as $role){$data=$ui->prepare(['user'=>['email'=>'test@example.invalid','role'=>$role]]+$flags);$links=[];foreach($data['adminNavigation'] as $g)foreach($g['items'] as $item)$links[]=$item['href'];
    $check(in_array('/admin/products/',$links,true),'catalog existing role '.$role);
    $check(in_array('/admin/requests/?type=order',$links,true)===($role!=='editor'),'private role '.$role);
    $check(in_array('/admin/seo/',$links,true)===($role!=='manager'),'seo role '.$role);
    $check(in_array('/admin/security/',$links,true)===($role==='administrator'),'audit role '.$role);
    $check(in_array('/admin/content/?type=service',$links,true)&&in_array('/admin/content/?type=project',$links,true),'existing content retained '.$role);
}
$check($ui->prepare([])===[],'guest has no shell data');
$view=new \Denors\Support\View($root.'/resources/views');$login=$view->render('pages/admin',['csrf'=>str_repeat('a',64)]);
$check(str_contains($login,'autocomplete="username"')&&str_contains($login,'autocomplete="current-password"')&&!str_contains($login,'class="admin-sidebar"'),'login semantics');
$check(str_contains($login,'name="csrf"')&&str_contains($login,'action="/admin/login/"'),'login endpoint retained');
$check(!str_contains($login,'http://')&&!str_contains($login,'https://'),'no external login resources');
$portablePdo=new class extends PDO{
    public int $calls=0;
    public function __construct(){}
    public function prepare(string $query,array $options=[]):PDOStatement|false{
        if(str_contains($query,'UNION'))throw new RuntimeException('Composite prepared statements unsupported.');
        ++$this->calls;
        return new class extends PDOStatement{
            private string $kind='';
            public function execute(?array $params=null):bool{$this->kind=$params[0];return true;}
            public function fetchAll(int $mode=PDO::FETCH_DEFAULT,mixed ...$args):array{
                return [['id'=>1,'kind'=>$this->kind,'created_at'=>match($this->kind){'order'=>'2026-12-13 12:00:00','estimate'=>'2026-12-13 14:00:00',default=>'2026-12-13 13:00:00'}]];
            }
        };
    }
};
$portableOverview=new \Denors\Admin\AdminOverview($portablePdo);$recent=$portableOverview->requests('',2);
$check(array_column($recent,'kind')===['estimate','inquiry'],'portable combined chronology and final limit');
$check($portablePdo->calls===3,'bounded independent statements');
$check(array_column($portableOverview->requests('order',5),'kind')===['order']&&$portablePdo->calls===4,'single type uses one statement');
$env=\Denors\Support\Environment::load($root.'/.env');
if($env->get('APP_ENV')==='local'&&$env->get('DENORS_DB_NAME')==='denors_local'){
    $pdo=\Denors\Import\CatalogDatabase::connect($env);$overview=new \Denors\Admin\AdminOverview($pdo);$counts=$overview->counts(true,true);
    $check($counts['products']===(int)$pdo->query('SELECT COUNT(*) FROM denors_products')->fetchColumn(),'count matches DB');
    foreach(['requests'=>7,'products'=>5,'posts'=>5,'reviews'=>5] as $method=>$limit){$rows=$overview->$method();$check(count($rows)<=$limit,'bounded widget '.$method);}
    $check(count($overview->requests('inquiry',5))<=5,'bounded inquiries');
    $plain=(new \Denors\Application($root.'/resources/views'))->handle('GET','/')->body;$withOverview=(new \Denors\Application($root.'/resources/views',adminOverview:$overview))->handle('GET','/')->body;
    $check($plain===$withOverview,'public response unchanged');
}
echo "PASS: $checks admin UI navigation/login/widgets/public isolation checks. Read-only.\n";
