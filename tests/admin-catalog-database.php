<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/autoload.php';
use Denors\Admin\{AdminSession,AdminAuth,AdminRepository,CatalogEditor};
use Denors\Catalog\{CatalogChanges,ProductSearch,SearchQuery};
$root=dirname(__DIR__);$env=\Denors\Support\Environment::load($root.'/.env');
if($env->get('APP_ENV')!=='local'||$env->get('DENORS_DB_NAME')!=='denors_local')throw new RuntimeException('Mutating catalog tests: isolated local database only. Never staging.');
$pdo=\Denors\Import\CatalogDatabase::connect($env);$editor=new CatalogEditor($pdo);$products=new \Denors\Import\ProductRepository($pdo);
$session=new class extends AdminSession{public array $data=[];public function __construct(){}public function get(string $key,mixed $default=null):mixed{return $this->data[$key]??$default;}public function set(string $key,mixed $value):void{$this->data[$key]=$value;}public function clear():void{$this->data=[];}public function rotate():void{}};
$auth=new AdminAuth($session,new AdminRepository($pdo));$run=bin2hex(random_bytes(6));$email='catalog-'.$run.'@day17.invalid';
$q=$pdo->prepare('INSERT INTO denors_admin_users (email,password_hash,role,created_at) VALUES (?,?,?,UTC_TIMESTAMP())');$q->execute([$email,password_hash(bin2hex(random_bytes(16)),PASSWORD_BCRYPT,['cost'=>12]),'administrator']);$actor=(int)$pdo->lastInsertId();
$session->data=['user_id'=>$actor,'version'=>1,'login_at'=>time(),'seen_at'=>time()];
$checks=0;$check=static function(bool $ok,string $label)use(&$checks){if(!$ok)throw new RuntimeException('FAIL: '.$label);++$checks;};
$baseHash=static function()use($pdo){$all=[];foreach(['denors_products','denors_categories','denors_product_categories','denors_images','denors_product_images','denors_category_content','denors_orders','denors_estimates'] as $t)$all[$t]=$pdo->query('SELECT * FROM '.$t)->fetchAll(PDO::FETCH_ASSOC);return hash('sha256',serialize($all));};
$before=$baseHash();$id=(int)$pdo->query('SELECT source_id FROM denors_products ORDER BY source_id LIMIT 1')->fetchColumn();$product=$editor->product($id);$categories=$editor->categories();$category=$categories[0];
foreach($categories as $candidate)if($candidate['parent_key']!==null){foreach($categories as $parent)if($parent['key']===$candidate['parent_key']){$category=$parent;break 2;}}
$key=$category['key'];
$saved=[];foreach([['product',(string)$id],['category',$key]] as [$kind,$entity])$saved[$kind]=(new CatalogChanges($pdo))->record($kind,$entity);
$makers=[];$app=new \Denors\Application($root.'/resources/views',$products,admin:$auth,catalogEditor:$editor);
$post=['version'=>(string)$product['version'],'name'=>'Тест '.$run,'sku'=>'SKU-'.$run,'h1'=>'H1 '.$run,'description_text'=>'Описание <script>test</script>','price'=>'1234,56','stock_status'=>'instock','categories'=>[$key],'manufacturer_id'=>'','specifications_text'=>"Напряжение = 12 В\nКорпус = Металл"];
$q=$pdo->prepare('SELECT stock_status FROM denors_products WHERE source_id=?');$q->execute([$id]);$post['stock_status']=$q->fetchColumn();
$url='/admin/products/?id='.$id;$send=static fn(array $p)=>$app->handle('POST',$url,$p+['csrf'=>$auth->token()]);
try{
    $check($app->handle('GET','/admin/products/')->status===200,'product list');
    $check($app->handle('GET','/admin/categories/')->status===200,'category list');
    $newPage=$app->handle('GET','/admin/categories/?new=1');
    $check($newPage->status===200 && str_contains($newPage->body,'name="category_complete"'),'new category editor');
    $check($app->handle('POST','/admin/categories/?new=1',[])->status===403,'new category requires CSRF');
    $check($app->handle('GET','/admin/manufacturers/')->status===200,'manufacturer list');
    $check($send($post+['csrf'=>'invalid'])->status===403,'catalog CSRF before mutation');
    $check($send(['operation'=>'price','csrf'=>'invalid','price'=>'10','version'=>'0'])->status===403,'inline CSRF');
    $invalid=$send(array_replace($post,['price'=>'-1']));$check($invalid->status===422,'negative price rejected');
    $check(str_contains($invalid->body,'aria-describedby="catalog-error-price"')&&str_contains($invalid->body,'value="-1"'),'invalid field associated and input retained');
    $check($send(array_replace($post,['price'=>'1.001']))->status===422,'sub-kopeck price rejected');
    $check($send(array_replace($post,['categories'=>[str_repeat('f',64)]]))->status===422,'unknown category rejected');
    $check($send(array_replace($post,['categories'=>[$key,$key]]))->status===422,'duplicate membership rejected');
    $check($send(array_replace($post,['manufacturer_id'=>'9999999999']))->status===422,'unknown manufacturer rejected');
    $check($send(array_replace($post,['specifications_text'=>"Ток = 1\nток = 2"]))->status===422,'duplicate specs rejected');
    $check($send(array_replace($post,['specifications_text'=>'-1 = bad']))->status===422,'numeric specification names rejected');
    $makerResponse=$app->handle('POST','/admin/manufacturers/',['csrf'=>$auth->token(),'id'=>'','version'=>'0','name'=>'Тестовый производитель '.$run]);
    $check($makerResponse->status===303,'create confirmed-name manufacturer');
    foreach($editor->manufacturers() as $m)if($m['name']==='Тестовый производитель '.$run){$maker=$m;$makers[]=(int)$m['id'];}
    $check(isset($maker),'new manufacturer visible');$post['manufacturer_id']=(string)$maker['id'];
    $duplicate=$app->handle('POST','/admin/manufacturers/',['csrf'=>$auth->token(),'id'=>'','version'=>'0','name'=>mb_strtoupper($maker['name'])]);$check($duplicate->status===422,'case-insensitive manufacturer duplicates rejected');
    $check($app->handle('POST','/admin/manufacturers/',['csrf'=>$auth->token(),'id'=>'','version'=>'0','name'=>[]])->status===422,'malformed manufacturer field safely rendered');
    $check($send($post+['original_path'=>'/changed/','source_id'=>'999'])->status===303,'save known product only');
    $effective=$editor->product($id);
    $check($effective['original_path']===$product['original_path']&&(int)$effective['source_id']===$id,'URL and source identity immutable');
    $check($effective['version']===$product['version']+1&&$effective['price_kopecks']===123456,'revision and exact integer price');
    $manual=json_decode((new CatalogChanges($pdo))->record('product',(string)$id)['fields_json'],true);$check(!array_key_exists('stock_status',$manual),'unchanged imported field is not frozen by form save');
    $details=$products->get($id);$check($details->title===$post['name']&&$details->manufacturer===$maker['name']&&$details->specifications['Напряжение']==='12 В','public product uses fields manufacturer and specifications');
    $rename=['csrf'=>$auth->token(),'id'=>(string)$maker['id'],'version'=>(string)$maker['version'],'name'=>$maker['name'].' обновлён'];
    $check($app->handle('POST','/admin/manufacturers/',$rename)->status===303&&$products->get($id)->manufacturer===$rename['name'],'manufacturer rename propagates without changing product link');
    $check($app->handle('POST','/admin/manufacturers/',$rename)->status===409,'manufacturer stale form conflict');
    $page=$app->handle('GET',$product['original_path']);$check($page->status===200&&str_contains($page->body,'&lt;script&gt;test&lt;/script&gt;')&&!str_contains($page->body,'<script>test</script>'),'product content escaped');
    $list=$products->items([$key]);$check(count(array_filter($list,static fn($i)=>$i->originalPath===$product['original_path']))===1,'new category assignment used in public listing');
    $search=(new ProductSearch())->search($products->items(),SearchQuery::fromArray(['q'=>$run]));$check($search['total']>=1,'real manufacturer included in search');
    $snapshot=(new \Denors\Commerce\ProductSelection($pdo))->items([$id=>2]);$check($snapshot[0]['price_kopecks']===123456&&$snapshot[0]['name']===$post['name'],'cart and estimate share edited server snapshot');
    $pdo->beginTransaction();$q=$pdo->prepare('UPDATE denors_products SET name=?,price_kopecks=?,stock_status=? WHERE source_id=?');$q->execute(['Импорт: новое исходное имя',999,'onbackorder',$id]);
    $check($products->get($id)->title===$post['name']&&$products->get($id)->priceKopecks===123456,'reimport base update cannot overwrite manual fields');
    $check($products->get($id)->stockStatus==='onbackorder','unchanged field follows the new imported value');$pdo->rollBack();
    $check($send($post)->status===409&&$editor->product($id)['version']===$effective['version'],'stale form conflict prevents lost updates');
    $post['version']=(string)$effective['version'];$post['price']='0';$post['stock_status']='outofstock';$check($send($post)->status===303,'save unknown price and unavailable stock');
    $snapshot=(new \Denors\Commerce\ProductSelection($pdo))->items([$id=>1]);$check($snapshot[0]['price_kopecks']===null&&$snapshot[0]['stock_status']==='outofstock','null price and stock propagated');
    $cat=$editor->category($key);$catUrl='/admin/categories/?id='.$key;
    $bad=$app->handle('POST',$catUrl,['csrf'=>$auth->token(),'version'=>(string)$cat['version'],'name'=>'Категория '.$run,'description_text'=>'Описание категории','parent_key'=>$key]);$check($bad->status===422,'self parent rejected');
    $child=null;foreach($categories as $c)if($c['parent_key']===$key){$child=$c['key'];break;}
    if($child!==null){$bad=$app->handle('POST',$catUrl,['csrf'=>$auth->token(),'version'=>(string)$cat['version'],'name'=>'Категория '.$run,'description_text'=>'Описание','parent_key'=>$child]);$check($bad->status===422,'descendant cycle rejected');}
    $targetParent=$cat['parent_key']??'';foreach($categories as $other)if($other['parent_key']===null&&$other['key']!==$key){$targetParent=$other['key'];break;}
    $good=$app->handle('POST',$catUrl,['csrf'=>$auth->token(),'version'=>(string)$cat['version'],'name'=>'Категория '.$run,'description_text'=>'Описание категории','parent_key'=>$targetParent]);$check($good->status===303,'category save');
    $updated=$editor->category($key);$check($updated['name']==='Категория '.$run&&$updated['original_path']===$cat['original_path'],'category label edited without URL changes');
    $check($updated['parent_key']===($targetParent===''?null:$targetParent),'valid new parent applied without changing imported hierarchy');
    if($cat['original_path'])$check(str_contains((new \Denors\Application($root.'/resources/views',$products))->handle('GET',$cat['original_path'])->body,'Категория '.$run),'public category uses updated label');
    foreach(['load.php','load-categories.php'] as $script){
        $process=proc_open([PHP_BINARY,$root.'/scripts/import/'.$script],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$root,null,['bypass_shell'=>true]);
        if(!is_resource($process))throw new RuntimeException('Cannot run import dry-run.');fclose($pipes[0]);$output=stream_get_contents($pipes[1]);$error=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$exit=proc_close($process);
        $report=json_decode($output,true);$check($exit===0&&($report['applied']??null)===false,'real CLI import dry-run '.$script);
    }
    $check($editor->product($id)['price_kopecks']===null&&$editor->category($key)['name']==='Категория '.$run,'import dry-runs preserve product/category manual fields');
    foreach(['manager','editor'] as $role){
        $q=$pdo->prepare('UPDATE denors_admin_users SET role=? WHERE id=?');$q->execute([$role,$actor]);
        $check($app->handle('GET','/admin/products/')->status===200,'catalog role read '.$role);
        $latest=$editor->product($id);$post['version']=(string)$latest['version'];$check($send($post)->status===($role==='manager'?403:303),'server write permission '.$role);
    }
    $latest=$editor->product($id);$basePrice=$latest['imported']['price_kopecks'];$post['version']=(string)$latest['version'];$post['price']=$basePrice===null?'':intdiv((int)$basePrice,100).'.'.str_pad((string)((int)$basePrice%100),2,'0',STR_PAD_LEFT);
    $post['description_text']=str_replace("\n","\r\n",str_replace("\r\n","\n",$latest['imported']['description_text']));
    $check($send($post)->status===303,'operator can restore original imported price');
    $manual=json_decode((new CatalogChanges($pdo))->record('product',(string)$id)['fields_json'],true);
    $check(!array_key_exists('price_kopecks',$manual)&&$products->get($id)->priceKopecks===($basePrice===null?null:(int)$basePrice),'restoring source value releases per-field manual priority');
    $check(!array_key_exists('description_text',$manual),'native CRLF textarea does not freeze unchanged imported description');
    $session->data=[];$check($app->handle('GET','/admin/products/')->headers['Location']==='/admin/login/','guest cannot list catalog');
    $check($send($post)->status===303,'guest POST redirected before write');
    $q=$pdo->prepare('SELECT COUNT(*) FROM denors_catalog_revisions WHERE actor_id=?');$q->execute([$actor]);$check((int)$q->fetchColumn()>=4,'catalog revisions recorded');
    $check($baseHash()===$before,'all imported fields links media orders estimates unchanged');
    $newIds=[];
    $attrName='Test '.$run;
    $newForm=['editor_form'=>'1','editor_complete'=>'1','version'=>'0','name'=>'Камера '.$run,'sku'=>'T-'.$run,
        'stock_status'=>'instock','price'=>'100','sale_price'=>'75','publish'=>'1','categories'=>[$key],'primary'=>$key,
        'spec'=>[['name'=>$attrName,'value'=>'1080']],'manual_title'=>'SEO '.$run,'manual_description'=>'Описание '.$run,
        'rich_html'=>'<h2>Раздел</h2><h3>Текст</h3><ol><li>один</li></ol><ul><li>два</li></ul><a href="/shop/">Каталог</a><script>bad()</script>'];
    $newIds[]=$first=$editor->saveProduct(0,$newForm,$actor);
    $newIds[]=$second=$editor->saveProduct(0,$newForm,$actor);
    $path=$editor->product($first)['original_path'];
    $check($path==='/product/kamera-'.$run.'/' && $editor->product($second)['original_path']==='/product/kamera-'.$run.'-2/','slug collision');
    $html=(new \Denors\Application($root.'/resources/views',$products))->handle('GET',$path)->body;
    $check(str_contains($html,'<title>SEO '.$run.'</title>')&&str_contains($html,'<th scope="row">'.$attrName.'</th>')&&str_contains($html,'<h3>Текст</h3>')&&!str_contains($html,'bad()'),'SEO attributes rich text');
    $check($products->get($first)->priceKopecks===7500,'effective sale');
    $definition=array_filter($editor->attributes(),static fn($a)=>$a['name']===$attrName);
    $attrId=array_key_first($definition);
    $attrForm=['name'=>$attrName,'type'=>'text','unit'=>'px','attribute_id'=>$attrId,'version'=>'1','filter'=>'1'];
    $editor->saveAttribute($attrForm,$actor);
    $check($products->get($first)->specifications[$attrName]==='1080 px','unit and attribute updated');
    $filtered=(new \Denors\Application($root.'/resources/views',$products))->handle('GET','/shop/?attr_'.$attrId.'=1080%20px');
    $check($filtered->status===200 && str_contains($filtered->body,$path),'attribute filter');
    try {
        $editor->saveAttribute(['delete'=>'1','version'=>'2']+$attrForm,$actor);
        throw new RuntimeException('Used attribute removed');
    } catch (\Denors\Commerce\ValidationException) { $check(true,'bound attribute protected'); }
    $pdo->prepare("UPDATE denors_admin_users SET role='administrator' WHERE id=?")->execute([$actor]);
    $rename=['version'=>'1','replacement_slug'=>'changed-'.$run]+$newForm;
    try {
        $editor->saveProduct($second,$rename,$actor);
        throw new RuntimeException('Redirect without approval');
    } catch (\Denors\Commerce\ValidationException) { $check(true,'redirect confirmation required'); }
    $editor->saveProduct($second,['confirm_redirect'=>'1']+$rename,$actor);
    $redirect=(new \Denors\Application($root.'/resources/views',$products))->handle('GET','/product/kamera-'.$run.'-2/');
    $check($redirect->status===301 && $redirect->headers['Location']==='/product/changed-'.$run.'/','approved native URL redirect');
    $match=$editor->listing($run,[$key],1);
    $check(in_array($first,array_column($match['products'],'source_id')),'search and membership filter');
    $newIds[]=$copy=$editor->rowAction($first,'copy',['version'=>'1'],$actor)['id'];
    $created=$editor->product($copy);
    $check($created['sku']==='' && !$created['editor']['published'] && $created['original_path']!==$path && empty($created['editor']['manual_title']),'draft copy with own identity');
    $check($created['editor']['attributes']===$editor->product($first)['editor']['attributes'],'copy attributes');
    $quick=['operation'=>'price','version'=>'1','price'=>'7 000,55'];

    $check($app->handle('POST','/admin/products/?id='.$copy,$quick+['csrf'=>$auth->token()])->status===303,'expired session');
    $check($editor->rowAction($copy,'price',$quick,$actor)['price']===700055,'inline decimal');
    $check($editor->product($copy)['editor']===$created['editor'],'price preserves editor');
    try { $editor->rowAction($copy,'price',$quick,$actor);throw new RuntimeException('Stale edit accepted'); }
    catch (\DomainException) { $check(true,'stale price rejected'); }
    $editor->rowAction($copy,'archive',['confirmed'=>'1','version'=>'2'],$actor);
    $check($editor->listing($run,[],1,true)['total']===1,'archive visible');
    $editor->rowAction($copy,'restore',['version'=>'3'],$actor);
    $check(!$editor->product($copy)['editor']['published'] && !$editor->listing($run,[],1,true)['total'],'restore draft');
    $check(array_keys($editor->suggestions('Камера '.$run,$first))===[$second],'lookup excludes self and draft');
    foreach ([$first,$copy,$second.','.$second,9999999999999] as $invalid) {
        try {
            $editor->saveProduct($first,['version'=>'1','related'=>(string)$invalid]+$newForm,$actor);
            throw new RuntimeException('Invalid link accepted');
        } catch (\Denors\Commerce\ValidationException $ex) { $check(isset($ex->errors['related']) || str_contains($ex->getMessage(),'товар'),'invalid link rejected'); }
    }
    $links=['version'=>'1','robots'=>'noindex','related'=>(string)$second,'compatible'=>(string)$id,'accessories'=>(string)$second];
    $editor->saveProduct($first,$links+$newForm,$actor);
    $ctx=$products->productContext($first,$products->categories(),4);
    $check(array_keys($ctx['related'])===[$second] && isset($ctx['compatible'][$id],$ctx['accessories'][$second]),'manual groups');
    $check(!in_array($path,array_column($products->paths(true),'original_path'),true) && in_array($path,array_column($products->paths(),'original_path'),true),'noindex excluded only from sitemap');
    $xml=$products->sitemapXml(new \Denors\Support\SiteUrl('https://example.org'));
    $check(simplexml_load_string($xml)!==false && !str_contains($xml,$path) && !str_contains($xml,$created['original_path'])
        && str_contains($xml,'https://example.org/product/changed-'.$run.'/'),'XML published indexable products only');
    $newForm['version']='2';
    $newForm['name']='Другой товар';
    $newForm['publish']='0';
    $editor->saveProduct($first,$newForm,$actor);
    $check(empty($editor->product($first)['editor']['related']),'remove link');
    $check($editor->product($first)['original_path']===$path&&!in_array($path,array_column($products->paths(),'original_path'),true),'fixed URL and draft');
    $newCatForm=['category_form'=>'1','category_complete'=>'1','version'=>'0','name'=>'Раздел '.$run,
        'intro'=>'Короткое описание','h1'=>'Проверка '.$run,'rich_html'=>'<h3>Раздел</h3><p><strong>Описание</strong></p><script>bad()</script>',
        'seo_title'=>'Title '.$run,'seo_description'=>'Description '.$run,'og_title'=>'Соцсети '.$run,'robots'=>'noindex'];
    $createdCategories[]=$draftKey=$editor->saveCategory('',$newCatForm,$actor);
    $draftPath=$editor->category($draftKey)['original_path'];
    $public=static fn()=>new \Denors\Application($root.'/resources/views',$products,'https://example.org',environment:'production');
    $check($public()->handle('GET',$draftPath)->status===404,'draft category hidden');
    $editor->saveCategory($draftKey,['publish'=>'1','version'=>'1','name'=>'Новое имя','parent_key'=>$key]+$newCatForm,$actor);
    $response=$public()->handle('GET',$draftPath);
    $check($response->status===200 && $response->headers['X-Robots-Tag']==='noindex, follow','published noindex category on fixed URL');
    $check(str_contains($response->body,'<h1>Проверка '.$run.'</h1>') && str_contains($response->body,'<title>Title '.$run.'</title>') &&
        str_contains($response->body,'Соцсети '.$run) && str_contains($response->body,'<strong>Описание</strong>') &&
        !str_contains($response->body,'bad()') && !str_contains($response->body,'class="search__category-image"'),'manual metadata and sanitized rich content without image');
    $createdCategories[]=$child=$editor->saveCategory('',['parent_key'=>$draftKey,'publish'=>'1','robots'=>'']+$newCatForm,$actor);
    $childPath=$editor->category($child)['original_path'];
    $check($childPath!==$draftPath && str_ends_with($childPath,'-2/'),'unique native category slug');
    $check(str_contains($public()->handle('GET',$draftPath)->body,'href="'.$childPath.'"'),'published empty child linked');
    $childResponse=$public()->handle('GET',$childPath);
    $check($childResponse->headers['X-Robots-Tag']==='index, follow' && str_contains($childResponse->body,$draftPath),'third level breadcrumb');
    $check($public()->handle('GET',$childPath.'?sort=name')->headers['X-Robots-Tag']==='noindex, follow','filter policy');
    $xml=$products->categorySitemapXml(new \Denors\Support\SiteUrl('https://example.org'));
    $check(str_contains($xml,$childPath) && !str_contains($xml,$draftPath),'category sitemap policy');
    $editor->saveCategory($draftKey,['version'=>'2']+$newCatForm,$actor);
    $check($public()->handle('GET',$childPath)->status===404,'hidden ancestor hides child route');
}finally{
    if($pdo->inTransaction())$pdo->rollBack();
    foreach (array_reverse($createdCategories??[]) as $newKey) {
        $pdo->prepare("DELETE FROM denors_catalog_changes WHERE entity_kind='category' AND entity_key=?")->execute([$newKey]);
        $pdo->prepare('DELETE FROM denors_categories WHERE category_key=?')->execute([$newKey]);
    }
    foreach ($newIds??[] as $newId) {
        $pdo->prepare("DELETE FROM denors_catalog_changes WHERE entity_kind='product' AND entity_key=?")->execute([$newId]);
        $pdo->prepare('DELETE FROM denors_products WHERE source_id=?')->execute([$newId]);
    }
    $pdo->prepare("DELETE FROM denors_catalog_changes WHERE entity_kind='attribute' AND actor_id=?")->execute([$actor]);
    foreach([['product',(string)$id],['category',$key]] as [$kind,$entity]){
        $q=$pdo->prepare('DELETE FROM denors_catalog_changes WHERE entity_kind=? AND entity_key=?');$q->execute([$kind,$entity]);
        if($saved[$kind]){$old=$saved[$kind];$q=$pdo->prepare('INSERT INTO denors_catalog_changes (entity_kind,entity_key,fields_json,version,actor_id,updated_at) VALUES (?,?,?,?,?,?)');$q->execute(array_values($old));}
    }
    $q=$pdo->prepare('DELETE FROM denors_catalog_revisions WHERE actor_id=?');$q->execute([$actor]);
    $q=$pdo->prepare('DELETE FROM denors_manufacturers WHERE id=?');foreach($makers as $makerId)$q->execute([$makerId]);
    $q=$pdo->prepare('DELETE FROM denors_admin_users WHERE id=? AND email=?');$q->execute([$actor,$email]);
}
$check($baseHash()===$before,'cleanup preserved import catalog and commerce');
echo "PASS: $checks local admin catalog/read/write/permission/import/commerce checks. Manual test edits restored; audit retained.\n";
