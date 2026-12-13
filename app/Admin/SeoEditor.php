<?php
declare(strict_types=1);
namespace Denors\Admin;
use PDO;
use Denors\Seo\{SeoRegistry,SeoStore};
use Denors\Content\ContentBlocks;
use Denors\Commerce\ValidationException;

final readonly class SeoEditor
{
    public function __construct(private PDO $pdo,private SeoRegistry $registry,private SeoStore $store){}
    public function listing():array
    {
        $entries=$this->registry->entries();$records=$this->store->records();$used=[];
        foreach($entries as &$entry){$row=$records[$entry['key']]??null;$entry['record']=$row;$entry['effective']=$row&&$row['published_json']!==null?json_decode($row['published_json'],true,flags:JSON_THROW_ON_ERROR):$entry['base'];
            foreach(['title','description'] as $field){$norm=SeoRegistry::normalized($entry['effective'][$field]);if($norm!=='')$used[$field][$norm]=($used[$field][$norm]??0)+1;}
        }unset($entry);
        foreach($entries as &$entry){$entry['warnings']=[];foreach(['title'=>'Title','description'=>'Description'] as $field=>$label){$norm=SeoRegistry::normalized($entry['effective'][$field]);if($norm==='')$entry['warnings'][]='Не заполнен '.$label;elseif(($used[$field][$norm]??0)>1)$entry['warnings'][]='Повторяется '.$label;}}unset($entry);
        return $entries;
    }
    public function get(string $key):?array
    {
        $entry=$this->registry->entries()[$key]??null;if(!$entry)return null;
        $row=$this->store->record($key);
        return $entry+['record'=>$row,'values'=>$row?json_decode($row['draft_json'],true,flags:JSON_THROW_ON_ERROR):$entry['base'],'version'=>(int)($row['version']??0),'history'=>$this->store->history($key)];
    }
    public static function fields(array $post,bool $publish):array
    {
        foreach(['path','original_path','canonical','redirect','robots'] as $protected)if(array_key_exists($protected,$post))throw new ValidationException([$protected=>'URL, canonical, robots и перенаправления через эту форму не меняются.']);
        $fields=[];
        foreach(['title'=>500,'description'=>2000,'body_text'=>60000] as $field=>$limit)$fields[$field]=RequestDesk::text($post,$field,$limit,$publish&&$field!=='body_text');
        foreach(['title','description'] as $field)if(preg_match('/[<>\r\n]/',$fields[$field]))throw new ValidationException([$field=>'Введите обычный текст одной строкой.']);
        try{$blocks=ContentBlocks::parse($fields['body_text']);}catch(\InvalidArgumentException $e){throw new ValidationException(['body_text'=>$e->getMessage()]);}
        foreach($blocks as $block){if(isset($block['text'])&&mb_strlen($block['text'])>20000)throw new ValidationException(['body_text'=>'Сократите абзац до 20000 символов.']);}
        return $fields;
    }
    public function save(string $key,array $post,int $actor):void
    {
        $action=RequestDesk::text($post,'action',32,true);if(!in_array($action,['save_draft','publish','unpublish'],true))throw new ValidationException(['action'=>'Выберите действие.']);
        $version=RequestDesk::version($post['version']??null);$fields=$action==='unpublish'?null:self::fields($post,$action==='publish');
        if((int)$this->pdo->query("SELECT GET_LOCK('denors_seo_write',0)")->fetchColumn()!==1)throw new \DomainException('SEO сейчас сохраняется. Повторите действие.');
        try{
            $this->pdo->beginTransaction();$q=$this->pdo->prepare('SELECT role,active FROM denors_admin_users WHERE id=? FOR UPDATE');$q->execute([$actor]);$user=$q->fetch(PDO::FETCH_ASSOC);
            if(!$user||!(int)$user['active']||!in_array($user['role'],['administrator','editor'],true)||($action!=='save_draft'&&$user['role']!=='administrator'))throw new \UnexpectedValueException('Недостаточно прав для этого действия.');
            $entries=$this->registry->entries();$entry=$entries[$key]??null;if(!$entry)throw new \OutOfBoundsException('Страница не найдена.');
            $old=$this->store->record($key,true);
            if((int)($old['version']??0)!==$version)throw new \DomainException('SEO уже изменено. Откройте актуальную форму и сравните правки.');
            if($old&&$old['original_path']!==$entry['path'])throw new \DomainException('Несовпадение исходного URL.');
            if($action==='unpublish'&&!$old)throw new ValidationException(['action'=>'Нет сохранённых изменений.']);
            if($action==='publish'){
                $records=$this->store->records();
                foreach($entries as $otherKey=>$other){if($otherKey===$key)continue;$record=$records[$otherKey]??null;$effective=$record&&$record['published_json']!==null?json_decode($record['published_json'],true,flags:JSON_THROW_ON_ERROR):$other['base'];
                    foreach(['title','description'] as $field)if(SeoRegistry::normalized($fields[$field])===SeoRegistry::normalized($effective[$field]))throw new ValidationException([$field=>'Метаданные повторяют страницу '.$other['path'].'. Укажите уникальный текст.']);
                }
            }
            $draft=$fields===null?$old['draft_json']:json_encode($fields,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
            $published=match($action){'publish'=>$draft,'unpublish'=>null,default=>$old['published_json']??null};
            $publishedAt=$action==='publish'?gmdate('Y-m-d H:i:s'):($action==='unpublish'?null:($old['published_at']??null));
            $q=$this->pdo->prepare('INSERT INTO denors_seo_records (page_key,original_path,draft_json,published_json,version,actor_id,updated_at,published_at) VALUES (?,?,?,?,?,?,UTC_TIMESTAMP(),?) ON DUPLICATE KEY UPDATE draft_json=VALUES(draft_json),published_json=VALUES(published_json),version=VALUES(version),actor_id=VALUES(actor_id),updated_at=VALUES(updated_at),published_at=VALUES(published_at)');$q->execute([$key,$entry['path'],$draft,$published,$version+1,$actor,$publishedAt]);
            $q=$this->pdo->prepare('INSERT INTO denors_seo_revisions (page_key,action,before_json,after_json,actor_id,created_at) VALUES (?,?,?,?,?,UTC_TIMESTAMP())');$q->execute([$key,$action,$old?json_encode($old,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR):null,json_encode(['draft'=>$draft,'published'=>$published],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$actor]);
            (new AdminRepository($this->pdo))->audit('seo_'.$action,$actor);$this->pdo->commit();
        }catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
        finally{$this->pdo->query("SELECT RELEASE_LOCK('denors_seo_write')");}
    }
}
