<?php
declare(strict_types=1);
namespace Denors\Seo;
use PDO;

/** SEO publications supplement source data; draft never enters a public response. */
final readonly class SeoStore
{
    public function __construct(private PDO $pdo){}
    public static function key(string $path):string{return hash('sha256',$path);}
    public function record(string $key,bool $lock=false):?array
    {
        $q=$this->pdo->prepare('SELECT * FROM denors_seo_records WHERE page_key=?'.($lock?' FOR UPDATE':''));$q->execute([$key]);return $q->fetch(PDO::FETCH_ASSOC)?:null;
    }
    public function published(string $path):?array
    {
        $row=$this->record(self::key($path));
        return $row&&$row['original_path']===$path&&$row['published_json']!==null?json_decode($row['published_json'],true,flags:JSON_THROW_ON_ERROR):null;
    }
    public function records():array
    {
        $rows=[];foreach($this->pdo->query('SELECT * FROM denors_seo_records') as $row)$rows[$row['page_key']]=$row;return $rows;
    }
    public function history(string $key):array
    {
        $q=$this->pdo->prepare('SELECT action,before_json,after_json,actor_id,created_at FROM denors_seo_revisions WHERE page_key=? ORDER BY id DESC LIMIT 50');$q->execute([$key]);return $q->fetchAll(PDO::FETCH_ASSOC);
    }
}
