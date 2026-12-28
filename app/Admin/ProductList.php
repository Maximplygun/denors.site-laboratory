<?php
declare(strict_types=1);
namespace Denors\Admin;

use Denors\Catalog\{CatalogChanges,CategoryTree};
use Denors\Commerce\ValidationException;
use Denors\Import\ProductCsv;
use PDO;

trait ProductList
{
    public function seoDefaults(int $id,array $categories): array
    {
        $repo=new \Denors\Import\ProductRepository($this->pdo);
        $category=$repo->productContext($id,$categories,0)['category']??[];
        return \Denors\Seo\ProductSeo::defaults($repo->get($id),$category)+['primary'=>$category['key']??''];
    }

    public function suggestions(string $term,int $exclude,array $selected=[]): array
    {
        if (!$selected && mb_strlen($term)<2) return [];
        $rows=$this->listing($term,[],1,false,true,$exclude,$selected)['products'];
        $images=(new AdminOverview($this->pdo))->images(array_column($rows,'source_id'));
        $result=[];
        foreach ($rows as $row) {
            $id=(int)$row['source_id'];
            $editor=$row['editor']??[];
            $price=$editor['sale']??$row['price_kopecks'];
            $image=isset($editor['gallery'])?($editor['gallery'][0]['path']??null):($images[$id]??null);
            $result[$id]=['id'=>$id,'name'=>$row['name'],'sku'=>$row['sku'],
                'image'=>$image??'/assets/images/admin-product-placeholder.svg',
                'price'=>$price?number_format($price/100,2,',',' ').' ₽':'Без цены',
                'stock'=>['instock'=>'В наличии','onbackorder'=>'Под заказ','outofstock'=>'Нет в наличии'][$row['stock_status']]];
        }
        return $result;
    }

    /** Filter and paginate before fetching image paths or product editor data. */
    public function listing(string $q,array $keys,int $page,bool $archive=false,bool $lookup=false,int $exclude=0,array $selected=[]):array
    {
        $params=[];
        $where=["COALESCE(JSON_UNQUOTE(JSON_EXTRACT(c.fields_json,'$.editor.archived')),'false')=".($archive?"'true'":"'false'")];
        if ($selected) {
            $where[]='p.source_id IN ('.implode(',',array_fill(0,count($selected),'?')).')';
            $params=array_values($selected);
        }
        if ($lookup) {
            $where[]="COALESCE(JSON_UNQUOTE(JSON_EXTRACT(c.fields_json,'$.editor.published')),'true')='true' AND p.source_id<>?";
            $params[]=$exclude;
        }
        if ($keys) {
            $db=implode(',',array_fill(0,count($keys),'?'));
            $manual=implode(' OR ',array_fill(0,count($keys),"JSON_CONTAINS(c.fields_json,JSON_QUOTE(?),'$.categories')"));
            $where[]="IF(JSON_CONTAINS_PATH(c.fields_json,'one','$.categories'),($manual),
                EXISTS(SELECT 1 FROM denors_product_categories pc WHERE pc.source_id=p.source_id AND pc.category_key IN ($db)))";
            array_push($params,...$keys,...$keys);
        }
        if ($q!=='') {
            $where[]="LOCATE(LOWER(?),LOWER(CONCAT_WS(' ',COALESCE(JSON_UNQUOTE(JSON_EXTRACT(c.fields_json,'$.name')),p.name),
                COALESCE(JSON_UNQUOTE(JSON_EXTRACT(c.fields_json,'$.sku')),p.sku),p.source_id,m.name)))>0";
            $params[]=$q;
        }
        $from=" FROM denors_products p LEFT JOIN denors_catalog_changes c ON c.entity_kind='product' AND c.entity_key=CAST(p.source_id AS CHAR)
            LEFT JOIN denors_manufacturers m ON m.id=CAST(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(c.fields_json,'$.manufacturer_id')),'null') AS UNSIGNED)
            WHERE ".implode(' AND ',$where);
        $limit=$selected?count($selected):($lookup?10:30);
        $total=0;
        if (!$lookup) {
            $count=$this->pdo->prepare('SELECT COUNT(*)'.$from);
            $count->execute($params);
            $total=(int)$count->fetchColumn();
        }
        $pages=max(1,(int)ceil($total/$limit));
        $page=min($pages,max(1,$page));
        $query=$this->pdo->prepare('SELECT p.source_id,p.name,p.sku,p.original_path,p.price_kopecks,p.stock_status,p.source_payload LIKE \'{"origin":"admin"}\' AS native,
            c.fields_json,COALESCE(c.version,0) AS version,
            (SELECT GROUP_CONCAT(pc.category_key ORDER BY pc.category_key) FROM denors_product_categories pc WHERE pc.source_id=p.source_id) memberships'
            .$from.' ORDER BY p.source_id DESC LIMIT '.$limit.' OFFSET '.(($page-1)*$limit));
        $query->execute($params);
        $products=[];
        foreach ($query as $row) {
            $fields=json_decode($row['fields_json']??'{}',true,flags:JSON_THROW_ON_ERROR);
            $row['categories']=$row['memberships']?explode(',',$row['memberships']):[];
            $row['manual']=array_key_exists('price_kopecks',$fields);
            unset($row['fields_json']);
            $products[]=array_replace($row,$fields);
        }
        return compact('products','total','pages','page','q','archive');
    }

    public function rowAction(int $id,string $operation,array $post,int $actor):array
    {
        $version=$this->version($post);
        $result=[];
        $this->write(function() use ($id,$operation,$post,$actor,$version,&$result) {
            $row=$this->product($id);
            if (!$row || $version!==$row['version']) throw new \DomainException('Товар изменился. Обновите список.');
            $record=(new CatalogChanges($this->pdo))->record('product',(string)$id,true);
            $fields=json_decode($record['fields_json']??'{}',true,flags:JSON_THROW_ON_ERROR);
            $editor=$fields['editor']??[];
            if (($editor['archived']??false)!==($operation==='restore')) throw new \DomainException('Проверьте статус архива.');
            if ($operation==='copy') {
                $row['name']=mb_substr($row['name'],0,245).' — копия';
                $row['h1']=$row['name'];
                $row['sku']='';
                $copy=$this->insertProduct([],$row);
                $extra=array_intersect_key($editor,array_flip(['html','attributes','primary','gallery']));
                $extra['gallery']=$this->gallery($id);
                $extra['legacy_categories']=$row['categories'];
                $extra['published']=false;
                $extra['robots']='noindex';
                $extra['copy_review']=true;
                $this->save('product',(string)$copy,['editor'=>$extra]+array_intersect_key($row,
                    array_flip(['manufacturer_id','categories','specifications'])),0,$actor);
                $result=['id'=>$copy];
                return;
            }
            if ($operation==='price') {
                $price=$this->text($post,'price',32,true);
                if (!preg_match('/^(?:\d+|\d{1,3}(?:[ \x{00a0}\x{202f}]\d{3})+)(?:[.,]\d{1,2})?$/uD',$price))
                    throw new ValidationException(['price'=>'Введите сумму с точностью до копейки или 0.']);
                try { $amount=ProductCsv::priceKopecks(preg_replace('/\s+/u','',$price)); }
                catch (\RuntimeException) { throw new ValidationException(['price'=>'Недопустимая сумма.']); }
                if (!empty($editor['sale']) && $amount<=$editor['sale']) throw new ValidationException(['price'=>'Сначала измените акцию в карточке.']);
                if (!empty($editor['sale'])) $fields['editor']['regular_price']=$amount;
                $fields['price_kopecks']=$amount;
                $result=['price'=>$amount,'version'=>$version+1];
            } elseif ($operation==='archive' && ($post['confirmed']??'')==='1') {
                $fields['editor']['restore_public']=$editor['published']??true;
                $fields['editor']['archived']=true;
                $fields['editor']['published']=false;
            } elseif ($operation==='restore') {
                $fields['editor']['published']=$editor['restore_public']??false;
                unset($fields['editor']['archived'],$fields['editor']['restore_public']);
            } else throw new ValidationException(['action'=>'Подтвердите действие.']);
            $this->save('product',(string)$id,$fields,$version,$actor);
        });
        return $result;
    }
}
