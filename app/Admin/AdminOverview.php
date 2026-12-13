<?php
declare(strict_types=1);
namespace Denors\Admin;
use PDO;
use Denors\Content\{BlogCatalog,ContentRegistry};

/** Read-only, bounded presentation queries. No schema or workflow changes. */
final readonly class AdminOverview
{
    public function __construct(private PDO $pdo){}
    public function counts(bool $catalog,bool $requests):array
    {
        $result=['products'=>$catalog?(int)$this->pdo->query('SELECT COUNT(*) FROM denors_products')->fetchColumn():null,'requests'=>[]];
        if($requests)$result['requests']=(new RequestDesk($this->pdo))->summary();
        return $result;
    }
    public function requests(string $kind='',int $limit=7):array
    {
        if($kind!==''&&!isset(RequestDesk::KINDS[$kind]))$kind='';
        $rows=[];
        foreach(['order'=>'denors_orders','estimate'=>'denors_estimates','inquiry'=>'denors_inquiries'] as $type=>$table){
            if($kind!==''&&$kind!==$type)continue;
            $sql="SELECT s.id,s.customer_name,s.created_at,COALESCE(w.status,'new') status,'$type' kind".($type==='inquiry'?',s.comment':",'' comment")." FROM $table s LEFT JOIN denors_request_workflow w ON w.request_kind=? AND w.request_id=s.id ORDER BY s.created_at DESC,s.id DESC LIMIT $limit";
            $q=$this->pdo->prepare($sql);$q->execute([$type]);array_push($rows,...$q->fetchAll(PDO::FETCH_ASSOC));
        }
        usort($rows,static fn($a,$b)=>strcmp($b['created_at'],$a['created_at'])?:((int)$b['id']<=>(int)$a['id'])?:strcmp($a['kind'],$b['kind']));
        return array_slice($rows,0,$limit);
    }
    public function products():array
    {
        $rows=$this->pdo->query('SELECT source_id,name,sku,price_kopecks,stock_status FROM denors_products ORDER BY source_id DESC LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);
        if(!$rows)return [];$ids=array_column($rows,'source_id');$marks=implode(',',array_fill(0,count($ids),'?'));
        $q=$this->pdo->prepare("SELECT entity_key,fields_json FROM denors_catalog_changes WHERE entity_kind='product' AND entity_key IN ($marks)");$q->execute($ids);$overrides=[];foreach($q as $r)$overrides[$r['entity_key']]=json_decode($r['fields_json'],true,flags:JSON_THROW_ON_ERROR);
        $images=$this->images($ids);
        foreach($rows as &$row){$row=array_replace($row,array_intersect_key($overrides[$row['source_id']]??[],$row));$row['image']=$images[$row['source_id']]??null;}unset($row);return $rows;
    }
    public function posts():array
    {
        $blog=new BlogCatalog(dirname(__DIR__,2).'/resources/content/blog.json');$posts=array_values($blog->posts);usort($posts,static fn($a,$b)=>strcmp($b['published_at'],$a['published_at']));$posts=array_slice($posts,0,5);
        $q=$this->pdo->query("SELECT content_key,draft_json,published_json,updated_at FROM denors_content_records WHERE content_kind='post' ORDER BY updated_at DESC LIMIT 5");$records=[];foreach($q as $row)$records[$row['content_key']]=$row;
        foreach($posts as &$p){$p['key']=ContentRegistry::key('post',$p['path']);$record=$records[$p['key']]??null;$p['draft']=$record!==null;if($record&&$record['published_json']!==null){$published=json_decode($record['published_json'],true,flags:JSON_THROW_ON_ERROR);$p['title']=$published['title'];}$p['category']=$blog->categories[$p['category_slug']]['name'];}unset($p);return $posts;
    }
    public function reviews():array
    {
        $rows=$this->pdo->query("SELECT content_key,draft_json,published_json,updated_at FROM denors_content_records WHERE content_kind='review' ORDER BY (published_json IS NULL) DESC,updated_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
        foreach($rows as &$row){$row['values']=json_decode($row['published_json']??$row['draft_json'],true,flags:JSON_THROW_ON_ERROR);}unset($row);return $rows;
    }
    public function images(array $ids):array
    {
        $ids=array_slice($ids,0,30);if(!$ids)return [];$marks=implode(',',array_fill(0,count($ids),'?'));
        $q=$this->pdo->prepare("SELECT pi.source_id,i.local_path FROM denors_product_images pi JOIN denors_images i ON i.image_key=pi.image_key WHERE pi.source_id IN ($marks) AND i.download_status='ok' ORDER BY pi.position,pi.role");$q->execute($ids);$images=[];
        foreach($q as $r)if(!isset($images[$r['source_id']])&&str_starts_with($r['local_path'],'/wp-content/uploads/')&&!str_contains($r['local_path'],'..'))$images[$r['source_id']]=$r['local_path'];return $images;
    }
}
