<?php
declare(strict_types=1);
namespace Denors\Admin;
use PDO;
use Denors\Catalog\CatalogChanges;
use Denors\Commerce\ValidationException;

final readonly class CatalogEditor
{
    use ProductEditing, ProductList;
    public function __construct(private PDO $pdo){}
    public function products():array
    {
        $changes=new CatalogChanges($this->pdo);$changes->records();$rows=$this->pdo->query('SELECT source_id,name,sku,h1,description_text,price_kopecks,stock_status,original_path,seo_title,seo_description FROM denors_products ORDER BY source_id')->fetchAll(PDO::FETCH_ASSOC);
        foreach($rows as &$row)$row=$changes->apply('product',(string)$row['source_id'],$row);unset($row);return $rows;
    }
    public function categories():array{return (new \Denors\Import\ProductRepository($this->pdo))->categories();}
    public function manufacturers():array{return (new CatalogChanges($this->pdo))->manufacturers();}
    public function product(int $id):?array
    {
        $q=$this->pdo->prepare('SELECT * FROM denors_products WHERE source_id=?');$q->execute([$id]);$row=$q->fetch(PDO::FETCH_ASSOC);if(!$row)return null;
        $q=$this->pdo->prepare('SELECT category_key FROM denors_product_categories WHERE source_id=? ORDER BY category_key');$q->execute([$id]);
        $row+=['categories'=>$q->fetchAll(PDO::FETCH_COLUMN),'manufacturer_id'=>null,'specifications'=>[]];
        $source=json_decode($row['source_payload'],true,flags:JSON_THROW_ON_ERROR);
        $meta=\Denors\Import\ProductCsv::metadata(($source['source_rows']??$source)[0]??[]);
        $row['specifications']=$meta['specifications']??[];
        $imported=array_intersect_key($row,array_flip(['name','sku','h1','description_text','price_kopecks','stock_status']));
        $changes=new CatalogChanges($this->pdo);$row=$changes->apply('product',(string)$id,$row);$row['imported']=$imported;
        $row['version']=(int)($changes->record('product',(string)$id)['version']??0);return $row;
    }
    public function category(string $key):?array
    {
        foreach($this->categories() as $row)if($row['key']===$key){$row['version']=(int)((new CatalogChanges($this->pdo))->record('category',$key)['version']??0);$q=$this->pdo->prepare('SELECT name,parent_key,description_text FROM denors_categories WHERE category_key=?');$q->execute([$key]);$row['imported']=$q->fetch(PDO::FETCH_ASSOC);return $row;}return null;
    }
    private function text(array $post,string $key,int $limit,bool $required=false):string
    {
        $v=$post[$key]??'';
        if(is_string($v))$v=str_replace(["\r\n","\r"],"\n",$v);
        if(!is_string($v)||!mb_check_encoding($v,'UTF-8')||mb_strlen($v)>$limit||preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$v)||($required&&trim($v)===''))throw new ValidationException([$key=>'Проверьте значение и длину поля.']);
        return trim($v);
    }
    private function version(array $post):int
    {
        $v=$post['version']??null;if(!is_string($v)||!preg_match('/\A(?:0|[1-9][0-9]{0,8})\z/',$v))throw new ValidationException(['version'=>'Откройте форму заново.']);return (int)$v;
    }
    /** Serialize manual changes with existing import; every write + full revision + audit is atomic. */
    private function write(callable $operation):void
    {
        if((int)$this->pdo->query("SELECT GET_LOCK('denors_catalog_import',0)")->fetchColumn()!==1)throw new \DomainException('Каталог сейчас обновляется. Повторите сохранение позже.');
        try{$this->pdo->beginTransaction();$operation();$this->pdo->commit();}
        catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
        finally{$this->pdo->query("SELECT RELEASE_LOCK('denors_catalog_import')");}
    }
    private function revision(string $kind,string $key,array $before,array $after,int $actor):void
    {
        $q=$this->pdo->prepare('INSERT INTO denors_catalog_revisions (entity_kind,entity_key,before_json,after_json,actor_id,created_at) VALUES (?,?,?,?,?,UTC_TIMESTAMP())');
        $q->execute([$kind,$key,json_encode($before,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),json_encode($after,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$actor]);
        (new AdminRepository($this->pdo))->audit('catalog_'.$kind.'_saved',$actor,$kind==='product'||$kind==='manufacturer'?(int)$key:null);
    }
    private function save(string $kind,string $key,array $fields,int $expected,int $actor):void
    {
        $old=(new CatalogChanges($this->pdo))->record($kind,$key,true);
        if((int)($old['version']??0)!==$expected)throw new \DomainException('Запись уже изменена. Откройте её заново и сравните данные.');
        $before=$old?json_decode($old['fields_json'],true,flags:JSON_THROW_ON_ERROR):[];
        $q=$this->pdo->prepare('INSERT INTO denors_catalog_changes (entity_kind,entity_key,fields_json,version,actor_id,updated_at) VALUES (?,?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE fields_json=VALUES(fields_json),version=VALUES(version),actor_id=VALUES(actor_id),updated_at=VALUES(updated_at)');
        $q->execute([$kind,$key,json_encode($fields,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$expected+1,$actor]);$this->revision($kind,$key,$before,$fields,$actor);
    }
    public function saveProduct(int $id,array $post,int $actor):int
    {
        $version=$this->version($post);
        $fields=[];foreach(['name'=>255,'sku'=>255,'h1'=>255,'description_text'=>60000] as $key=>$limit)$fields[$key]=$this->text($post,$key,$limit,$key==='name');
        if ($fields['h1']==='') $fields['h1']=$fields['name'];
        if (!empty($post['rich_html']) && is_string($post['rich_html']) && strlen($post['rich_html'])<=720000) {
            $fields['description_text']=\Denors\Catalog\ProductHtml::text(\Denors\Catalog\ProductHtml::clean($post['rich_html']));
        }
        $price=$this->text($post,'price',32);try{$fields['price_kopecks']=\Denors\Import\ProductCsv::priceKopecks($price);}catch(\RuntimeException){throw new ValidationException(['price'=>'Цена: число с двумя знаками после запятой; пусто или 0 — без цены.']);}
        $stock=$post['stock_status']??null;if(!is_string($stock)||!in_array($stock,['instock','outofstock','onbackorder'],true))throw new ValidationException(['stock_status'=>'Выберите наличие.']);$fields['stock_status']=$stock;
        $keys=$post['categories']??[];if(!is_array($keys)||!array_is_list($keys)||count($keys)>100)throw new ValidationException(['categories'=>'Проверьте категории.']);
        foreach($keys as $key)if(!is_string($key)||!preg_match('/\A[a-f0-9]{64}\z/',$key))throw new ValidationException(['categories'=>'Проверьте категории.']);
        if(count(array_unique($keys))!==count($keys))throw new ValidationException(['categories'=>'Повтор категории.']);sort($keys);$fields['categories']=$keys;
        $manufacturer=$this->text($post,'manufacturer_id',18);if($manufacturer!==''&&!preg_match('/\A[1-9][0-9]{0,17}\z/',$manufacturer))throw new ValidationException(['manufacturer_id'=>'Проверьте производителя.']);$fields['manufacturer_id']=$manufacturer===''?null:(int)$manufacturer;
        $specs=[];$seen=[];foreach(explode("\n",$this->text($post,'specifications_text',30000)) as $line){if(trim($line)==='')continue;$pair=explode('=',$line,2);$name=trim($pair[0]);$value=trim($pair[1]??'');$norm=mb_strtolower($name);
            if(count($specs)>=30||$name===''||$value===''||is_numeric($name)||mb_strlen($name)>100||mb_strlen($value)>1000||isset($seen[$norm]))throw new ValidationException(['specifications_text'=>'До 30 строк «Название = значение», без пустых или повторных названий.']);$seen[$norm]=true;$specs[$name]=$value;}
        $fields['specifications']=$specs;
        $this->write(function()use(&$id,$fields,$version,$actor,$post){
            if (!$id) $id=$this->insertProduct($post,$fields);
            if ($version!==(int)((new CatalogChanges($this->pdo))->record('product',(string)$id,true)['version']??0)) {
                throw new \DomainException('Запись уже изменена. Откройте её заново и сравните данные.');
            }
            $previous=$id?(new CatalogChanges($this->pdo))->apply('product',(string)$id,[]):[];
            if (!empty($previous['editor']['archived'])) throw new \DomainException('Сначала восстановите товар из архива.');
            if (($post['editor_form']??'')==='1') {
                $current=$this->product($id);
                $primary=$this->text($post,'primary',64);
                $native=$current['source_payload']==='{"origin":"admin"}';
                if ($native && ($post['publish']??'')==='1' && $primary==='') {
                    throw new ValidationException(['primary'=>'Перед публикацией выберите основную категорию.']);
                }
                $legacy=$previous['editor']['legacy_categories']??($native?[]:$current['categories']);
                $fields['categories']=array_values(array_unique(array_merge($legacy,$primary!==''?[$primary]:[])));
                sort($fields['categories']);
            }
            $extra=$this->productExtras($id,$post,$fields,$actor);
            if (isset($legacy) && !$native) $extra['legacy_categories']=$legacy;
            if ($extra) $fields['editor']=$extra;
            $q=$this->pdo->prepare('SELECT * FROM denors_products WHERE source_id=? FOR UPDATE');$q->execute([$id]);$base=$q->fetch(PDO::FETCH_ASSOC);if(!$base)throw new ValidationException(['id'=>'Товар не найден.']);
            $base['price_kopecks']=$base['price_kopecks']===null?null:(int)$base['price_kopecks'];
            $q=$this->pdo->prepare('SELECT category_key FROM denors_product_categories WHERE source_id=? ORDER BY category_key');$q->execute([$id]);
            $base+=['categories'=>$q->fetchAll(PDO::FETCH_COLUMN),'manufacturer_id'=>null,'specifications'=>[]];
            $known=array_column($this->categories(),'key');foreach($fields['categories'] as $key)if(!in_array($key,$known,true))throw new ValidationException(['categories'=>'Категория не найдена.']);
            if($fields['manufacturer_id']!==null&&!in_array($fields['manufacturer_id'],array_map('intval',array_column($this->manufacturers(),'id')),true))throw new ValidationException(['manufacturer_id'=>'Производитель не найден.']);
            $base+=['editor'=>[]];$manual=[];foreach($fields as $key=>$value){$original=is_string($base[$key])?trim(str_replace(["\r\n","\r"],"\n",$base[$key])):$base[$key];if($value!==$original)$manual[$key]=$value;}
            if (array_key_exists('price_kopecks',$previous) && $previous['price_kopecks']===$fields['price_kopecks']) $manual['price_kopecks']=$fields['price_kopecks'];
            $this->save('product',(string)$id,$manual,$version,$actor);
        });
        return $id;
    }
    public function saveCategory(string $key,array $post,int $actor):void
    {
        $version=$this->version($post);$fields=['name'=>$this->text($post,'name',255,true),'description_text'=>$this->text($post,'description_text',60000)];
        $parent=$this->text($post,'parent_key',64);$fields['parent_key']=$parent===''?null:$parent;
        $this->write(function()use($key,$fields,$version,$actor){
            $q=$this->pdo->prepare('SELECT category_key,name,parent_key,description_text FROM denors_categories WHERE category_key=? FOR UPDATE');$q->execute([$key]);$base=$q->fetch(PDO::FETCH_ASSOC);if(!$base)throw new ValidationException(['id'=>'Категория не найдена.']);$base['description_text']??='';
            $map=[];foreach($this->categories() as $row)$map[$row['key']]=$row['parent_key'];$map[$key]=$fields['parent_key'];
            if($fields['parent_key']!==null&&!array_key_exists($fields['parent_key'],$map))throw new ValidationException(['parent_key'=>'Родитель не найден.']);
            $seen=[$key=>true];$current=$fields['parent_key'];while($current!==null){if(isset($seen[$current]))throw new ValidationException(['parent_key'=>'Категория не может быть своим потомком.']);$seen[$current]=true;$current=$map[$current]??null;}
            $manual=[];foreach($fields as $field=>$value){$original=is_string($base[$field])?trim(str_replace(["\r\n","\r"],"\n",$base[$field])):$base[$field];if($value!==$original)$manual[$field]=$value;}
            $this->save('category',$key,$manual,$version,$actor);
        });
    }
    public function saveManufacturer(array $post,int $actor):void
    {
        $name=$this->text($post,'name',160,true);$name=preg_replace('/\s+/u',' ',$name);$hash=hash('sha256',mb_strtolower($name));$version=$this->version($post);$id=$post['id']??'';
        if(!is_string($id)||($id!==''&&!preg_match('/\A[1-9][0-9]{0,17}\z/',$id)))throw new ValidationException(['id'=>'Проверьте ID.']);
        $this->write(function()use($id,$name,$hash,$version,$actor){
            $before=[];
            if($id!==''){$q=$this->pdo->prepare('SELECT * FROM denors_manufacturers WHERE id=? FOR UPDATE');$q->execute([$id]);$before=$q->fetch(PDO::FETCH_ASSOC);if(!$before||(int)$before['version']!==$version)throw new \DomainException('Производитель изменён или удалён. Обновите список.');}
            elseif($version!==0)throw new \DomainException('Обновите список.');
            $q=$this->pdo->prepare('SELECT id FROM denors_manufacturers WHERE name_hash=? AND id<>?');$q->execute([$hash,$id?:0]);if($q->fetchColumn())throw new ValidationException(['name'=>'Такой производитель уже есть.']);
            if($id===''){$q=$this->pdo->prepare('INSERT INTO denors_manufacturers (name,name_hash,version,updated_at) VALUES (?,?,1,UTC_TIMESTAMP())');$q->execute([$name,$hash]);$key=(string)$this->pdo->lastInsertId();}
            else{$q=$this->pdo->prepare('UPDATE denors_manufacturers SET name=?,name_hash=?,version=version+1,updated_at=UTC_TIMESTAMP() WHERE id=?');$q->execute([$name,$hash,$id]);$key=$id;}
            $this->revision('manufacturer',$key,$before?:[],['name'=>$name],$actor);
        });
    }
}
