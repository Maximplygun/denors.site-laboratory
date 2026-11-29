<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
require dirname(__DIR__,2).'/bootstrap/autoload.php';
$root=dirname(__DIR__,2);$env=\Denors\Support\Environment::load($root.'/.env');
if(!in_array($env->get('APP_ENV','local'),['local','staging'],true))throw new RuntimeException('Local/staging category import only.');
$pdo=\Denors\Import\CatalogDatabase::connect($env);
if((int)$pdo->query("SELECT GET_LOCK('denors_catalog_import',0)")->fetchColumn()!==1)throw new RuntimeException('Import already running.');
if(in_array('--init-schema',$argv,true))$pdo->exec(file_get_contents($root.'/database/schema/category-content.sql'));
$options=getopt('',['init-schema','apply','package:']);
$package=json_decode(file_get_contents($options['package']??$root.'/storage/import/categories.json'),true,flags:JSON_THROW_ON_ERROR);
$manifest=json_decode(file_get_contents($root.'/storage/import/images.json'),true,flags:JSON_THROW_ON_ERROR);
$protected=static function()use($pdo):string{
    $data=[];foreach(['denors_products','denors_product_categories','denors_product_images','denors_images'] as $table){$rows=$pdo->query('SELECT * FROM '.$table)->fetchAll(PDO::FETCH_ASSOC);$rows=array_map(static fn($r)=>json_encode($r,JSON_THROW_ON_ERROR),$rows);sort($rows);$data[$table]=$rows;}
    return hash('sha256',json_encode($data,JSON_THROW_ON_ERROR));
};
$upsert=static function(string $table,array $values)use($pdo):void{
    $columns=array_keys($values);$updates=implode(',',array_map(static fn($name)=>$name.'=VALUES('.$name.')',$columns));
    $pdo->prepare('INSERT INTO '.$table.' ('.implode(',',$columns).') VALUES ('.implode(',',array_fill(0,count($columns),'?')).') ON DUPLICATE KEY UPDATE '.$updates)->execute(array_values($values));
};
$pdo->beginTransaction();
try{
    $before=$protected();$apply=in_array('--apply',$argv,true);
    if($apply){
        $backup=[];foreach(['denors_categories','denors_category_content'] as $table)$backup[$table]=$pdo->query('SELECT * FROM '.$table)->fetchAll(PDO::FETCH_ASSOC);
        $folder=$root.'/storage/import/backups';if(!is_dir($folder))mkdir($folder,0700,true);
        $file=$folder.'/categories-'.gmdate('YmdHis').'-'.bin2hex(random_bytes(4)).'.json';$bytes=json_encode($backup,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        if(file_put_contents($file,$bytes,LOCK_EX)!==strlen($bytes))throw new RuntimeException('Category backup failed.');chmod($file,0600);
    }
    $added=0;$matched=0;$ids=[];$keys=[];
    foreach($package['categories'] as $category){
        $key=$category['key'];
        if(!is_int($category['source_term_id']) || $category['source_term_id']<=0 || isset($ids[$category['source_term_id']]) || isset($keys[$key]) || $key!==hash('sha256',json_encode($category['chain'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)))throw new RuntimeException('Invalid category identity.');
        $ids[$category['source_term_id']]=true;$keys[$key]=true;
        $check=$pdo->prepare('SELECT category_key,source_term_id FROM denors_category_content WHERE source_term_id=? OR category_key=? FOR UPDATE');$check->execute([$category['source_term_id'],$key]);
        foreach($check->fetchAll(PDO::FETCH_ASSOC) as $old)if($old['category_key']!==$key || (int)$old['source_term_id']!==$category['source_term_id'])throw new RuntimeException('Category term identity conflict.');
        $check=$pdo->prepare('SELECT name,parent_key FROM denors_categories WHERE category_key=? FOR UPDATE');$check->execute([$key]);$existing=$check->fetch(PDO::FETCH_ASSOC);
        if($existing && ($existing['name']!==$category['name'] || $existing['parent_key']!==$category['parent_key']))throw new RuntimeException('Category hierarchy conflict.');
        $existing?++$matched:++$added;
        $core=['category_key'=>$key,'name'=>$category['name'],'parent_key'=>$category['parent_key'],'chain_json'=>json_encode($category['chain'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)];
        if(($package['version']??1)===2){
            $path=\Denors\Import\CategoryCsv::originalPath($category['original_url']);
            if($path!==$category['original_path'])throw new RuntimeException('Category path differs from permalink.');
            $check=$pdo->prepare('SELECT category_key FROM denors_categories WHERE original_path=? AND category_key<>?');$check->execute([$path,$key]);
            if($check->fetchColumn()!==false)throw new RuntimeException('Category URL collision.');
            $check=$pdo->prepare('SELECT original_path FROM denors_categories WHERE category_key=?');$check->execute([$key]);$previousPath=$check->fetchColumn();
            if(is_string($previousPath) && $previousPath!==$path)throw new RuntimeException('Existing category URL changed.');
            $core['original_path']=$path;$core['description_text']=$category['description_text'];
        }
        $image=null;
        if($category['image_url']!==null){
            $image=$manifest[hash('sha256',$category['image_url'])]??[];
            if(!\Denors\Import\ProductCsv::imageUrl($category['image_url']) || ($image['status']??'')!=='ok' || ($image['path']??'')!==rawurldecode(parse_url($category['image_url'],PHP_URL_PATH)) || !is_file($root.'/public'.$image['path']) || hash_file('sha256',$root.'/public'.$image['path'])!==$image['sha256'])throw new RuntimeException('Category image missing or checksum differs.');
        }
        $upsert('denors_categories',$core);
        $upsert('denors_category_content',['category_key'=>$key,'source_term_id'=>$category['source_term_id'],'slug'=>$category['slug'],'seo_title'=>$category['seo_title'],'seo_description'=>$category['seo_description'],'image_url'=>$category['image_url'],'image_path'=>$image['path']??null,'image_sha256'=>$image['sha256']??null,'source_payload'=>json_encode($category['source_payload'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'import_hash'=>$package['source_sha256']]);
    }
    if($protected()!==$before)throw new RuntimeException('Product data changed during category import.');
    $result=['applied'=>$apply,'matched'=>$matched,'added'=>$added,'categories'=>count($package['categories']),'products_unchanged'=>true,'source_sha256'=>$package['source_sha256']];
    $apply?$pdo->commit():$pdo->rollBack();
    file_put_contents($root.'/storage/import/category-import-log.jsonl',json_encode(['at'=>gmdate('c')]+$result,JSON_THROW_ON_ERROR)."\n",FILE_APPEND|LOCK_EX);
    echo json_encode($result,JSON_PRETTY_PRINT),PHP_EOL;
}catch(Throwable $error){if($pdo->inTransaction())$pdo->rollBack();throw $error;}
finally{$pdo->query("SELECT RELEASE_LOCK('denors_catalog_import')");}
