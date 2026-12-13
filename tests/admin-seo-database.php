<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/autoload.php';
use Denors\Admin\{AdminAuth,AdminSession,AdminRepository,SeoEditor};
use Denors\Seo\{SeoStore,SeoRegistry,SeoMetadata};
$root=dirname(__DIR__);$env=\Denors\Support\Environment::load($root.'/.env');
if($env->get('APP_ENV')!=='local'||$env->get('DENORS_DB_NAME')!=='denors_local')throw new RuntimeException('Mutating SEO tests: denors_local only.');
$pdo=\Denors\Import\CatalogDatabase::connect($env);$store=new SeoStore($pdo);$content=new \Denors\Content\ContentStore($pdo);$registry=new SeoRegistry($pdo,$content);$editor=new SeoEditor($pdo,$registry,$store);$entries=$registry->entries();
$session=new class extends AdminSession{public array $data=[];public function __construct(){}public function get(string $key,mixed $default=null):mixed{return $this->data[$key]??$default;}public function set(string $key,mixed $value):void{$this->data[$key]=$value;}public function clear():void{$this->data=[];}};
$run=bin2hex(random_bytes(6));$q=$pdo->prepare('INSERT INTO denors_admin_users (email,password_hash,role,created_at) VALUES (?,?,?,UTC_TIMESTAMP())');$q->execute(['seo-'.$run.'@day20.invalid',password_hash(bin2hex(random_bytes(16)),PASSWORD_BCRYPT),'administrator']);$actor=(int)$pdo->lastInsertId();
$session->data=['user_id'=>$actor,'version'=>1,'login_at'=>time(),'seen_at'=>time()];$auth=new AdminAuth($session,new AdminRepository($pdo));$products=new \Denors\Import\ProductRepository($pdo);
$app=static fn($origin='https://denors.ru')=>new \Denors\Application($root.'/resources/views',$products,$origin,admin:$auth,content:$content,seo:$store,seoEditor:$editor);
$checks=0;$check=static function(bool $ok,string $label)use(&$checks){if(!$ok)throw new RuntimeException('FAIL: '.$label);++$checks;};
$send=static fn($key,$data)=>$app()->handle('POST','/admin/seo/?key='.$key,$data+['csrf'=>$auth->token()]);
$role=static function($role)use($pdo,$actor){$q=$pdo->prepare('UPDATE denors_admin_users SET role=? WHERE id=?');$q->execute([$role,$actor]);};
$hash=static function()use($pdo,$root){$all=[];foreach(['denors_products','denors_categories','denors_category_content','denors_orders','denors_estimates','denors_content_records','denors_catalog_changes'] as $table)$all[$table]=$pdo->query('SELECT * FROM '.$table)->fetchAll(PDO::FETCH_ASSOC);foreach(['config/blog-redirects.php','config/legacy-redirects.php','resources/content/blog.json'] as $file)$all[$file]=hash_file('sha256',$root.'/'.$file);return hash('sha256',serialize($all));};$before=$hash();$saved=[];
$paths=['/','/shop/','/about_us/','/blog/'];foreach(['product','category','blog'] as $kind)foreach($entries as $entry)if($entry['kind']===$kind&&($kind!=='blog'||!in_array($entry['path'],$paths,true))){$paths[]=$entry['path'];break;}
$blog=new \Denors\Content\BlogCatalog($root.'/resources/content/blog.json');$paths[]=array_key_first($blog->posts);$paths=array_unique($paths);
try{
    $check(count($entries)===515,'all existing page registry');
    $check($app()->handle('GET','/admin/seo/')->status===200,'SEO listing');
    $check($app()->handle('GET','/admin/seo/?type=product&q=GELEOS&issues=1')->status===200,'filter issues and query');
    $check($app()->handle('GET','/admin/seo/?page=2')->status===200,'list pagination');
    foreach(['?key[]=a','?key=unknown','?key='.str_repeat('f',64),'?q[]=x','?type=unknown','?page=0'] as $bad)$check($app()->handle('GET','/admin/seo/'.$bad)->status===404,'invalid URL '.$bad);
    foreach($paths as $index=>$path){
        $key=SeoStore::key($path);$saved[$key]=$store->record($key);$version=(string)($saved[$key]['version']??0);
        $post=['action'=>'save_draft','version'=>$version,'title'=>'SEO '.$run.' '.$index,'description'=>'Описание SEO '.$run.' '.$index,'body_text'=>"## Дополнительный раздел\n\nТекст SEO ".$run.' <script>bad()</script>'];
        $source=$app()->handle('GET',$path)->body;
        $check($app()->handle('POST','/admin/seo/?key='.$key,$post+['csrf'=>'invalid'])->status===403,'CSRF '.$path);
        $check($send($key,$post)->status===303,'draft saved '.$path);
        $check($app()->handle('GET',$path)->body===$source,'draft not public '.$path);
        $preview=$app()->handle('GET','/admin/seo/?key='.$key.'&preview=1');$check($preview->status===200&&str_contains($preview->body,'&lt;script&gt;bad()')&&!str_contains($preview->body,'<script>bad()'),'safe preview '.$path);
        $post['version']=(string)((int)$version+1);$post['action']='publish';$check($send($key,$post)->status===303,'publish '.$path);
        $html=$app()->handle('GET',$path)->body;$doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="UTF-8">'.$html);$xp=new DOMXPath($doc);
        $check($xp->query('//title')->item(0)->textContent===$post['title']&&$xp->query('//meta[@name="description"]')->length===1,'metadata rendered '.$path);
        $check($xp->query('//link[@rel="canonical"]')->length===1&&$xp->query('//link[@rel="canonical"]')->item(0)->getAttribute('href')===($path==='/'?'https://denors.ru':'https://denors.ru'.$path),'canonical retained '.$path);
        $check($xp->query('//h1')->length===1&&str_contains($html,'&lt;script&gt;bad()'),'one H1 / escaped body '.$path);
        $check($xp->query('//meta[@property="og:title"]')->length===1&&$xp->query('//meta[@property="og:title"]')->item(0)->getAttribute('content')===$post['title'],'OG synchronized '.$path);
        $check($send($key,$post)->status===409,'stale version '.$path);
        $post['version']=(string)((int)$post['version']+1);$post['action']='save_draft';$post['title'].=' черновик';$check($send($key,$post)->status===303,'new draft '.$path);
        $check(!str_contains($app()->handle('GET',$path)->body,'черновик</title>'),'published retained '.$path);
        $translated=$app('https://denors.site-laboratory.ru')->handle('GET',$path)->body;$check(str_contains($translated,'https://denors.site-laboratory.ru'.($path==='/'?'':$path)),'domain independent key '.$path);
    }
    $key=SeoStore::key('/about_us/');$entry=$editor->get($key);$post=$entry['values']+['version'=>(string)$entry['version'],'action'=>'publish'];
    $check($send($key,array_replace($post,['canonical'=>'https://evil.invalid/']))->status===422,'canonical tamper blocked');
    $other=$store->published('/');$check($send($key,array_replace($post,['title'=>$other['title']]))->status===422,'duplicate title blocked');
    $check($send($key,array_replace($post,['description'=>$other['description']]))->status===422,'duplicate description blocked');
    $check($send($key,array_replace($post,['body_text'=>'##']))->status===422,'invalid blocks handled');
    $role('editor');$check($app()->handle('GET','/admin/seo/')->status===200,'editor read');$check($send($key,$post)->status===403,'editor publish denied');
    $check($send($key,array_replace($post,['action'=>'save_draft']))->status===303,'editor drafts');
    try{$editor->save($key,array_replace($post,['version'=>(string)($entry['version']+1)]),$actor);throw new RuntimeException('Editor direct publish accepted.');}catch(UnexpectedValueException){++$checks;}
    $role('manager');$check($app()->handle('GET','/admin/seo/')->status===403,'manager no SEO access');$check($send($key,$post)->status===403,'manager no SEO write');
    $role('administrator');$entry=$editor->get($key);$check($send($key,['version'=>(string)$entry['version'],'action'=>'unpublish'])->status===303,'reset publication');
    $check($store->published('/about_us/')===null&&$app()->handle('GET','/about_us/')->status===200,'reset keeps original route');
    $shop=SeoMetadata::resolve(['seoStore'=>$store],'https://denors.ru/shop/?page=2','source',null);$check(str_ends_with($shop['title'],'Страница 2')&&str_ends_with($shop['description'],'Страница 2.')&&$shop['body_text']==='','pagination unique metadata and no duplicate text');
    foreach(require $root.'/config/blog-redirects.php' as $from=>$to){$r=$app()->handle('GET',$from);$check($r->status===301&&$r->headers['Location']===$to,'agreed redirect retained');}
    $check($hash()===$before,'imports/content/orders/source files unchanged');
    $check(count($store->history(SeoStore::key('/')))>=3,'attributed revisions');
    $session->clear();$check($app()->handle('GET','/admin/seo/')->status===303,'guest protected');
    echo "PASS: $checks local SEO draft/publication/role/URL/metadata/import checks. Fixtures restored; audit retained.\n";
}finally{
    foreach($saved as $key=>$row){$q=$pdo->prepare('DELETE FROM denors_seo_records WHERE page_key=?');$q->execute([$key]);if($row){$q=$pdo->prepare('INSERT INTO denors_seo_records (page_key,original_path,draft_json,published_json,version,actor_id,updated_at,published_at) VALUES (?,?,?,?,?,?,?,?)');$q->execute(array_values($row));}}
    $q=$pdo->prepare('DELETE FROM denors_seo_revisions WHERE actor_id=?');$q->execute([$actor]);$q=$pdo->prepare('DELETE FROM denors_admin_users WHERE id=?');$q->execute([$actor]);
}
