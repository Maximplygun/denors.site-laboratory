<?php
declare(strict_types=1);
namespace Denors\Import;

/** Read-only review of the current normalized exports, not an import/apply routine. */
final class ImportReview
{
    public static function packages(array $products,array $categories):array
    {
        $errors=[];$warnings=[];$ids=[];$paths=[];$categoryIds=[];$keys=[];$media=[];
        $counts=['products'=>count($products['products']??[]),'categories'=>count($categories['categories']??[]),'priced'=>0,'zero_without_price'=>0,'approved_missing_price'=>0,'without_description'=>0,'without_images'=>0,'without_seo_description'=>0,'source_rows'=>0,'memberships'=>0];
        if(($products['version']??null)!==2||($products['zero_price_policy']??'')!=='include_without_price'||!empty($products['excluded_products']))$errors[]=['issue'=>'obsolete_product_policy'];
        if(($categories['version']??null)!==2)$errors[]=['issue'=>'category_urls_not_prepared'];
        foreach(['products'=>$products,'categories'=>$categories] as $kind=>$package)if(!preg_match('/\A[a-f0-9]{64}\z/',$package['source_sha256']??''))$errors[]=['issue'=>'missing_source_fingerprint','kind'=>$kind];
        foreach($categories['categories']??[] as $c){
            $key=$c['key']??'';$id=$c['source_term_id']??null;
            if(!is_string($key)||!preg_match('/\A[a-f0-9]{64}\z/',$key)||isset($keys[$key])||!is_int($id)||$id<1||isset($categoryIds[$id]))$errors[]=['issue'=>'duplicate_or_invalid_category_identity','id'=>$id];
            $keys[$key]=true;$categoryIds[$id]=true;
            try{if(CategoryCsv::originalPath($c['original_url']??'')!==($c['original_path']??null))throw new \RuntimeException();}catch(\Throwable){$errors[]=['issue'=>'invalid_category_url','id'=>$id];}
            $path=$c['original_path']??'';if(isset($paths[$path]))$errors[]=['issue'=>'duplicate_path','path'=>$path];$paths[$path]=true;
            if(!is_array($c['source_payload']??null)||!$c['source_payload'])$errors[]=['issue'=>'missing_category_source_row','id'=>$id];
            if(!empty($c['image_url']))$media[hash('sha256',$c['image_url'])]=$c['image_url'];
        }
        $tree=new \Denors\Catalog\CategoryTree($categories['categories']??[]);
        foreach($tree->issues() as $key=>$issue)$errors[]=['issue'=>'category_'.$issue,'key'=>$key];
        foreach($products['products']??[] as $p){
            $id=$p['source_id']??null;if(!is_int($id)||$id<1||isset($ids[$id]))$errors[]=['issue'=>'duplicate_or_invalid_product_id','id'=>$id];$ids[$id]=true;
            foreach(['sku','name','h1','seo_title','description_text','original_url','original_path','stock_status'] as $field)if(!array_key_exists($field,$p)||!is_string($p[$field])||!mb_check_encoding($p[$field],'UTF-8'))$errors[]=['issue'=>'invalid_product_field','id'=>$id,'field'=>$field];
            foreach(['name','h1','seo_title'] as $field)if(trim($p[$field]??'')==='')$errors[]=['issue'=>'empty_required_text','id'=>$id,'field'=>$field];
            try{\Denors\Catalog\OriginalPath::validate($p['original_path']??'');$parts=parse_url($p['original_url']??'');if(($parts['host']??'')!=='denors.ru'||($parts['scheme']??'')!=='https'||($parts['path']??null)!==($p['original_path']??null)||isset($parts['query'])||isset($parts['fragment'])||isset($parts['user'])||isset($parts['pass']))throw new \RuntimeException();}catch(\Throwable){$errors[]=['issue'=>'invalid_product_url','id'=>$id];}
            $path=$p['original_path']??'';if(isset($paths[$path]))$errors[]=['issue'=>'duplicate_path','path'=>$path];$paths[$path]=true;
            if(!in_array($p['stock_status']??'', ['instock','outofstock','onbackorder'],true))$errors[]=['issue'=>'invalid_stock','id'=>$id];
            $price=$p['price_kopecks']??null;$raw=$p['price_source']??null;
            try{if(!is_string($raw)||ProductCsv::priceKopecks($raw)!==$price)throw new \RuntimeException();}catch(\Throwable){$errors[]=['issue'=>'price_mismatch','id'=>$id];}
            if($price!==null)++$counts['priced'];elseif(is_string($raw)&&trim($raw)!=='')++$counts['zero_without_price'];
            else{
                $provenance=$p['restoration_provenance']??[];$matches=array_filter($products['supplemental_sources']??[],static fn($s)=>($s['product_id']??null)===$id&&($s['reason']??'')==='owner_approved_missing_price'&&($s['main_price_export_sha256']??null)===($products['source_sha256']??null)&&($s['original_csv_sha256']??null)===($provenance['original_csv_sha256']??null));
                if(!$matches)$errors[]=['issue'=>'missing_price_without_approved_provenance','id'=>$id];else ++$counts['approved_missing_price'];
            }
            if(trim($p['description_text']??'')==='')++$counts['without_description'];if(empty($p['images']))++$counts['without_images'];if(empty($p['seo_description']))++$counts['without_seo_description'];
            if(!is_array($p['source_rows']??null)||!$p['source_rows'])$errors[]=['issue'=>'missing_product_source_rows','id'=>$id];else $counts['source_rows']+=count($p['source_rows']);
            $links=$p['categories']??[];if(!$links||count($links)!==count(array_unique($links)))$errors[]=['issue'=>'empty_or_duplicate_memberships','id'=>$id];
            foreach($links as $key)if(!isset($keys[$key]))$errors[]=['issue'=>'unknown_category_membership','id'=>$id,'key'=>$key];$counts['memberships']+=count($links);
            foreach($p['images']??[] as $image){$url=$image['url']??'';if(!ProductCsv::imageUrl($url))$errors[]=['issue'=>'unsafe_media_url','id'=>$id];$media[hash('sha256',$url)]=$url;}
        }
        foreach($media as $key=>$url)if(($products['images'][$key]??$categories['images'][$key]??null)!==$url)$errors[]=['issue'=>'media_manifest_reference_missing','key'=>$key];
        $counts['roots']=count($tree->children());$counts['children']=$counts['categories']-$counts['roots'];$counts['unique_media_references']=count($media);
        if($counts['approved_missing_price'])$warnings[]=['issue'=>'restored_product_seo_requires_source_confirmation'];
        $warnings[]=['issue'=>'original_csv_bytes_not_rechecked','note'=>'Review uses stored normalized packages and retained source rows.'];
        return ['counts'=>$counts,'source_fingerprints'=>['products'=>$products['source_sha256']??null,'categories'=>$categories['source_sha256']??null],'errors'=>$errors,'warnings'=>$warnings,'package_ready'=>$errors===[]];
    }
    public static function database(\PDO $pdo,array $products,array $categories):array
    {
        $errors=[];$productRows=$pdo->query('SELECT source_id,name,sku,h1,description_text,original_path,price_kopecks,seo_title,seo_description,stock_status FROM denors_products ORDER BY source_id')->fetchAll(\PDO::FETCH_UNIQUE|\PDO::FETCH_ASSOC);
        foreach($products['products'] as $p){$row=$productRows[$p['source_id']]??null;if(!$row){$errors[]=['issue'=>'product_missing','id'=>$p['source_id']];continue;}
            foreach(['name','sku','h1','description_text','original_path','seo_title','seo_description','stock_status','price_kopecks'] as $field){$value=$row[$field];if($field==='price_kopecks'&&$value!==null)$value=(int)$value;if($value!==($p[$field]??null))$errors[]=['issue'=>'source_product_drift','id'=>$p['source_id'],'field'=>$field];}
        }
        $rows=$pdo->query('SELECT category_key,name,parent_key,original_path,description_text FROM denors_categories')->fetchAll(\PDO::FETCH_UNIQUE|\PDO::FETCH_ASSOC);
        foreach($categories['categories'] as $c){$row=$rows[$c['key']]??null;if(!$row){$errors[]=['issue'=>'category_missing','key'=>$c['key']];continue;}foreach(['name','parent_key','original_path','description_text'] as $field)if($row[$field]!==($c[$field]??null))$errors[]=['issue'=>'source_category_drift','key'=>$c['key'],'field'=>$field];}
        return ['products'=>count($productRows),'categories'=>count($rows),'extra_database_product_ids'=>array_values(array_diff(array_keys($productRows),array_column($products['products'],'source_id'))),'extra_database_category_keys'=>array_values(array_diff(array_keys($rows),array_column($categories['categories'],'key'))),'errors'=>$errors];
    }
    public static function protectedState(\PDO $pdo):array
    {
        $tables=['denors_orders'=>'id','denors_estimates'=>'id','denors_catalog_changes'=>'entity_kind,entity_key','denors_content_records'=>'content_kind,content_key','denors_seo_records'=>'page_key','denors_request_workflow'=>'request_kind,request_id','denors_request_events'=>'id','denors_contact_settings'=>'id'];$existing=$pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);$result=[];
        foreach($tables as $table=>$order){if(!in_array($table,$existing,true)){$result[$table]=['available'=>false];continue;}$digest=hash_init('sha256');$count=0;foreach($pdo->query("SELECT * FROM $table ORDER BY $order",\PDO::FETCH_ASSOC) as $row){hash_update($digest,json_encode($row,JSON_THROW_ON_ERROR)."\n");++$count;}$result[$table]=['available'=>true,'rows'=>$count,'sha256'=>hash_final($digest)];}
        return $result;
    }
}
