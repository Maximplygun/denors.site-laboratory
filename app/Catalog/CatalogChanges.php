<?php
declare(strict_types=1);
namespace Denors\Catalog;
use PDO;

/** Manual fields supplement the import; immutable identities/URLs never enter this layer. */
final class CatalogChanges
{
    public const FIELDS=[
        'product'=>['name','sku','h1','description_text','price_kopecks','stock_status','categories','manufacturer_id','specifications','editor'],
        'attribute'=>['name','code','visible','choices','unit','type','position','categories','filter','deleted'],
        'category'=>['name','parent_key','description_text','body_html','body_heading','intro','h1','alt','body_alt',
            'position','published','robots','image_path','hero_image','body_image','seo_title','seo_description',
            'og_title','og_description','twitter_title','twitter_description','og_image','twitter_image'],
    ];
    private ?bool $available=null;
    private ?array $records=null;
    private ?array $makers=null;
    public function __construct(private readonly PDO $pdo){}
    public function available():bool{return $this->available??=(bool)$this->pdo->query("SHOW TABLES LIKE 'denors_catalog_changes'")->fetchColumn();}
    public function records():array
    {
        if($this->records!==null)return $this->records;
        $this->records=[];
        if($this->available())foreach($this->pdo->query('SELECT * FROM denors_catalog_changes') as $row)$this->records[$row['entity_kind'].':'.$row['entity_key']]=$row;
        return $this->records;
    }
    public function record(string $kind,string $key,bool $lock=false):?array
    {
        if(!$this->available())return null;
        if(!$lock&&$this->records!==null)return $this->records[$kind.':'.$key]??null;
        $q=$this->pdo->prepare('SELECT * FROM denors_catalog_changes WHERE entity_kind=? AND entity_key=?'.($lock?' FOR UPDATE':''));$q->execute([$kind,$key]);return $q->fetch(PDO::FETCH_ASSOC)?:null;
    }
    public function apply(string $kind,string $key,array $base,bool $lock=false):array
    {
        $record=$this->record($kind,$key,$lock);
        if(!$record)return $base;
        $fields=json_decode($record['fields_json'],true,flags:JSON_THROW_ON_ERROR);
        return array_replace($base,array_intersect_key($fields,array_flip(self::FIELDS[$kind]??[])));
    }
    public function attributes():array
    {
        $all=[];
        foreach ($this->records() as $row) {
            if ($row['entity_kind']!=='attribute') continue;
            $a=json_decode($row['fields_json'],true,flags:JSON_THROW_ON_ERROR);
            if (empty($a['deleted'])) $all[$row['entity_key']]=$a+['version'=>$row['version']];
        }
        uasort($all,static fn($a,$b)=>$a['position']<=>$b['position']);
        return $all;
    }

    public static function displayValue(mixed $value):string
    {
        if (is_bool($value)) return $value?'Да':'Нет';
        return is_array($value)?implode(', ',$value):(string)$value;
    }

    public function present(array $row):array
    {
        $editor=$row['editor']??[];
        if (!empty($editor['sale'])) $row['price_kopecks']=$editor['sale'];
        if (!empty($editor['attributes'])) {
            $defs=$this->attributes();
            $row['specifications']=[];
            foreach ($editor['attributes'] as $id=>$value) {
                if (!isset($defs[$id])) continue;
                $a=$defs[$id];
                if (!empty($a['filter'])) {
                    foreach ((array)$value as $choice) $row['editor']['filterValues'][$id][]=trim(self::displayValue($choice).' '.$a['unit']);
                }
                if ($a['visible']??true) $row['specifications'][$a['name']]=trim(self::displayValue($value).' '.$a['unit']);
            }
        }
        return $row;
    }

    public function manufacturers():array
    {
        return $this->makers??=($this->available()?$this->pdo->query('SELECT id,name,version FROM denors_manufacturers ORDER BY name,id')->fetchAll(PDO::FETCH_ASSOC):[]);
    }
    public function manufacturerName(mixed $id):?string
    {
        if($id===null)return null;foreach($this->manufacturers() as $row)if((int)$row['id']===$id)return $row['name'];return null;
    }
    public function productIdsForCategories(array $keys):array
    {
        $q=$this->pdo->prepare('SELECT DISTINCT source_id FROM denors_product_categories WHERE category_key IN ('.implode(',',array_fill(0,count($keys),'?')).')');$q->execute($keys);
        $ids=array_fill_keys($q->fetchAll(PDO::FETCH_COLUMN),true);
        foreach($this->records() as $record){
            if($record['entity_kind']!=='product')continue;
            $fields=json_decode($record['fields_json'],true,flags:JSON_THROW_ON_ERROR);
            if(!array_key_exists('categories',$fields))continue;
            if(array_intersect($keys,$fields['categories']))$ids[$record['entity_key']]=true;else unset($ids[$record['entity_key']]);
        }
        return array_keys($ids);
    }
}
