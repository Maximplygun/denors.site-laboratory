<?php
declare(strict_types=1);
namespace Denors\Content;
use PDO;

/** Published snapshots only; saving a draft never changes public output. */
final class ContentStore
{
    private ?bool $hasSchema=null;
    public function __construct(private readonly PDO $pdo){}
    public function available():bool{return $this->hasSchema??=(bool)$this->pdo->query("SHOW TABLES LIKE 'denors_content_records'")->fetchColumn();}
    public function record(string $kind,string $key,bool $lock=false):?array
    {
        if(!$this->available())return null;
        $q=$this->pdo->prepare('SELECT * FROM denors_content_records WHERE content_kind=? AND content_key=?'.($lock?' FOR UPDATE':''));$q->execute([$kind,$key]);return $q->fetch(PDO::FETCH_ASSOC)?:null;
    }
    public function records():array{return $this->available()?$this->pdo->query('SELECT * FROM denors_content_records ORDER BY updated_at DESC,content_key')->fetchAll(PDO::FETCH_ASSOC):[];}
    public function published(string $kind,string $key):?array
    {
        $row=$this->record($kind,$key);return $row&&$row['published_json']!==null?json_decode($row['published_json'],true,flags:JSON_THROW_ON_ERROR):null;
    }
    public function collection(string $kind,?int $limit=null):array
    {
        if(!$this->available())return [];
        $q=$this->pdo->prepare('SELECT content_key,published_json FROM denors_content_records WHERE content_kind=? AND published_json IS NOT NULL');$q->execute([$kind]);
        $items=[];foreach($q->fetchAll(PDO::FETCH_ASSOC) as $row){
            $fields=json_decode($row['published_json'],true,flags:JSON_THROW_ON_ERROR);
            if(empty($fields['confirmed'])||trim($fields['source_note']??'')==='')continue;
            unset($fields['source_note'],$fields['confirmed']);$fields['key']=$row['content_key'];$fields['blocks']=ContentBlocks::parse($fields['body_text']);$items[]=$fields;
        }
        usort($items,static fn($a,$b)=>($a['position']<=>$b['position'])?:strcmp($a['key'],$b['key']));return $limit===null?$items:array_slice($items,0,$limit);
    }
    public function serviceSnapshots(): array
    {
        if (!$this->available()) return [];
        $rows = $this->pdo->query("SELECT content_key,published_json FROM denors_content_records WHERE content_kind='page' AND published_json IS NOT NULL");
        $published = [];
        foreach ($rows as $row) {
            $published[$row['content_key']] = json_decode($row['published_json'],true,flags:JSON_THROW_ON_ERROR);
        }
        return $published;
    }

    public function information(InformationPage $base):InformationPage
    {
        $data=$this->published('page',ContentRegistry::key('page',$base->originalPath));
        $hasReviews=$base->originalPath==='/reviews/'&&$this->collection('review')!==[];
        if($data===null)return $hasReviews?new InformationPage($base->originalPath,$base->title,$base->h1,$base->sections,$base->description,$base->lead,false,true):$base;
        return new InformationPage($base->originalPath,$data['title'],$data['h1'],ContentBlocks::sections(ContentBlocks::parse($data['body_text'])),$base->description,$data['lead']!==''?$data['lead']:null,false,$hasReviews);
    }
    public function post(array $base):array
    {
        $data=$this->published('post',ContentRegistry::key('post',$base['path']));
        if($data!==null){$base['title']=$data['title'];$base['h1']=$data['h1'];$base['blocks']=ContentBlocks::parse($data['body_text']);}return $base;
    }
    public function blogCategory(array $base):array
    {
        $data=$this->published('blog_category',ContentRegistry::key('blog_category',$base['path']));
        if($data!==null){$base['name']=$data['title'];$base['content_blocks']=ContentBlocks::parse($data['body_text']);}return $base;
    }
    public function home():array
    {
        $defaults=require dirname(__DIR__,2).'/config/home-content.php';
        foreach(['hero','layout'] as $kind)$defaults[$kind]=array_replace($defaults[$kind],$this->published($kind,ContentRegistry::key($kind,'home'))??[]);
        return $defaults+['services'=>$defaults['layout']['services']?$this->collection('service',6):[],'projects'=>$defaults['layout']['projects']?$this->collection('project',6):[],'reviews'=>$defaults['layout']['reviews']?$this->collection('review',6):[]];
    }
}
