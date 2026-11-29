<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/autoload.php';
use Denors\Import\CategoryCsv;
$checks=0;$assert=static function(bool $ok,string $message)use(&$checks):void{if(!$ok)throw new RuntimeException($message);++$checks;};
$header=['Term ID','Term Name','Term Slug','Image URL','Parent ID','Parent Name','SEO TITLE','SEO DESCRIPTION'];
$file=tempnam(sys_get_temp_dir(),'denors-category-');
$write=static function(array $rows)use($file,$header):void{$stream=fopen($file,'wb');fputcsv($stream,$header,';',escape:'');foreach($rows as $row)fputcsv($stream,$row,';',escape:'');fclose($stream);};
$rows=[['2','Подкатегория','child','','1','Родитель','%%term_title%% %%page%%','Описание раздела'],['1','Родитель','parent','https://denors.ru/wp-content/uploads/category.jpg','0','','','']];
try{
    $write($rows);$p=(new CategoryCsv())->read($file);
    $assert(count($p['categories'])===2,'Category count');
    $assert($p['categories'][1]['chain']===['Родитель','Подкатегория'],'Unsorted parents resolved');
    $assert($p['categories'][1]['seo_title']==='Подкатегория','Category Yoast variables');
    $assert($p['categories'][0]['seo_title']===null,'Missing SEO remains missing');
    $assert(count($p['images'])===1,'Category image extracted');
    foreach(['duplicate','cycle','missing_parent','parent_name','unsafe_image','unknown_variable'] as $case){
        $bad=$rows;
        if($case==='duplicate')$bad[]=$rows[0];
        if($case==='cycle'){$bad[1][4]='2';$bad[1][5]='Подкатегория';}
        if($case==='missing_parent')$bad[0][4]='99';
        if($case==='parent_name')$bad[0][5]='Другой';
        if($case==='unsafe_image')$bad[0][3]='https://example.com/image.jpg';
        if($case==='unknown_variable')$bad[0][6]='%%unknown%%';
        $write($bad);$failed=false;try{(new CategoryCsv())->read($file);}catch(RuntimeException){$failed=true;}
        $assert($failed,'Unsafe category accepted: '.$case);
    }
    $urlHeader=['Term ID','Term Name','Term Slug','Image URL','Parent ID','Description','Parent Name','SEO TITLE','SEO DESCRIPTION','Custom URI','Parent Slug','Term Permalink','Term Slug'];
    $stream=fopen($file,'wb');fputcsv($stream,$urlHeader,';',escape:'');
    fputcsv($stream,['1','Родитель','parent','','0','<h2>Описание</h2><p>Текст</p><script>bad()</script>','','SEO','Meta','exact-Case','','https://denors.ru/exact-Case/','parent'],';',escape:'');fclose($stream);
    $urlPackage=(new CategoryCsv())->read($file);
    $assert($urlPackage['version']===2 && $urlPackage['categories'][0]['original_path']==='/exact-Case/','Exact permalink, not slug');
    $assert($urlPackage['categories'][0]['description_text']==="Описание\n\nТекст",'Description HTML safely removed');
    foreach(['https://evil.example/path/','https://denors.ru/path/?q=x','https://denors.ru/path/#x','https://user@denors.ru/path/','https://denors.ru/shop/','https://denors.ru/product/existing/','https://denors.ru/../config/'] as $url){
        $failed=false;try{CategoryCsv::originalPath($url);}catch(\Throwable){$failed=true;}$assert($failed,'Unsafe permalink accepted');
    }
}finally{unlink($file);}
$root=dirname(__DIR__);$actual=$root.'/storage/import/categories.json';
if(is_file($actual)){
    $p=json_decode(file_get_contents($actual),true,flags:JSON_THROW_ON_ERROR);
    $assert(count($p['categories'])===54,'Actual 54 categories');
    $assert(count($p['images'])===53,'Actual 53 category images');
    $assert(count(array_filter(array_column($p['categories'],'seo_title')))===46,'46 SEO titles');
    $assert(count(array_filter(array_column($p['categories'],'seo_description')))===44,'44 SEO descriptions');
    $nodes=array_column($p['categories'],null,'key');
    foreach($p['categories'] as $c){
        $assert($c['parent_key']===null||isset($nodes[$c['parent_key']]),'Real parent exists');
        $assert(!str_contains(($c['seo_title']??'').($c['seo_description']??''),'%%'),'No Yoast tokens left');
        if($p['version']===2){
            $assert($c['original_path']===CategoryCsv::originalPath($c['original_url']),'Source permalink preserved');
            $assert(!preg_match('~</?(?:h[1-6]|p|div|span|script|style)\b~i',$c['description_text']),'Description plain text');
        }
    }
    $products=json_decode(file_get_contents($root.'/storage/import/products.json'),true,flags:JSON_THROW_ON_ERROR);
    foreach($products['categories'] as $c)$assert(isset($nodes[$c['key']])&&$nodes[$c['key']]['chain']===$c['chain'],'Existing category chain preserved');
    $manifest=json_decode(file_get_contents($root.'/storage/import/images.json'),true,flags:JSON_THROW_ON_ERROR);
    foreach($p['images'] as $key=>$url){$image=$manifest[$key]??[];$path=$root.'/public'.($image['path']??'');$info=is_file($path)?@getimagesize($path):false;
        $assert(($image['status']??'')==='ok'&&$info&&hash_file('sha256',$path)===$image['sha256'],'Category image bytes verified');
    }
}
echo "PASS: $checks category checks.\n";
