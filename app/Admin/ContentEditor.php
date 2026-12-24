<?php
declare(strict_types=1);
namespace Denors\Admin;
use PDO;
use Denors\Content\{ContentStore,ContentRegistry,ContentValidator};
use Denors\Commerce\ValidationException;

final readonly class ContentEditor
{
    public function __construct(private PDO $pdo,private ContentStore $store){}
    public function listing(string $kind):array
    {
        $rows=[];
        foreach(ContentRegistry::definitions() as $definition)if($definition['kind']===$kind)$rows[$definition['key']]=$definition+['record'=>$this->store->record($kind,$definition['key'])];
        if(in_array($kind,ContentRegistry::CUSTOM,true))foreach($this->store->records() as $record)if($record['content_kind']===$kind){$draft=json_decode($record['draft_json'],true,flags:JSON_THROW_ON_ERROR);$rows[$record['content_key']]=['kind'=>$kind,'key'=>$record['content_key'],'label'=>$draft['title']!==''?$draft['title']:'Без заголовка','path'=>null,'base'=>ContentRegistry::empty($kind),'record'=>$record];}
        return array_values($rows);
    }
    public function get(string $kind,string $key,bool $new=false):?array
    {
        $record=$this->store->record($kind,$key);$definition=ContentRegistry::definition($kind,$key);
        if($definition===null){if(!in_array($kind,ContentRegistry::CUSTOM,true)||(!$record&&!$new))return null;$definition=['kind'=>$kind,'key'=>$key,'label'=>'Новый материал','path'=>null,'base'=>ContentRegistry::empty($kind)];}
        return $definition+['record'=>$record,'values'=>$record?json_decode($record['draft_json'],true,flags:JSON_THROW_ON_ERROR):$definition['base'],'version'=>(int)($record['version']??0)];
    }
    public function save(string $kind,string $key,array $post,int $actor):void
    {
        if(!preg_match('/\A[a-f0-9]{64}\z/',$key))throw new ValidationException(['key'=>'Некорректный ключ материала.']);
        $action=$post['action']??'';if(!is_string($action)||!in_array($action,['save_draft','publish','unpublish'],true))throw new ValidationException(['action'=>'Выберите действие.']);
        $version=$post['version']??null;if(!is_string($version)||!preg_match('/\A(?:0|[1-9][0-9]{0,8})\z/',$version))throw new ValidationException(['version'=>'Откройте форму заново.']);
        $definition=ContentRegistry::definition($kind,$key);
        if($definition===null&&!in_array($kind,ContentRegistry::CUSTOM,true))throw new ValidationException(['key'=>'Нельзя создавать неизвестные страницы или URL.']);
        $fields=$action==='unpublish'?null:ContentValidator::fields($kind,$post,$action==='publish',isset($definition['base']['slug']));
        if((int)$this->pdo->query("SELECT GET_LOCK('denors_content_write',0)")->fetchColumn()!==1)throw new \DomainException('Контент сейчас сохраняется. Повторите действие.');
        try{
            $this->pdo->beginTransaction();
            // Serialize writes including first insert, so version=0 cannot race.
            $q=$this->pdo->prepare('SELECT active,role FROM denors_admin_users WHERE id=? FOR UPDATE');$q->execute([$actor]);$user=$q->fetch(PDO::FETCH_ASSOC);
            if(!$user||!(int)$user['active']||!in_array($user['role'],['administrator','editor'],true)||($action!=='save_draft'&&$user['role']!=='administrator'))throw new \UnexpectedValueException('Недостаточно прав для этого действия.');
            $old=$this->store->record($kind,$key,true);
            if((int)($old['version']??0)!==(int)$version)throw new \DomainException('Материал уже изменён. Откройте актуальные данные и сравните правки.');
            if($action==='unpublish'&&!$old)throw new ValidationException(['action'=>'Сначала сохраните черновик.']);
            $draft=$fields===null?$old['draft_json']:json_encode($fields,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
            $published=match($action){'publish'=>$draft,'unpublish'=>null,default=>$old['published_json']??null};
            $publishedAt=$action==='publish'?gmdate('Y-m-d H:i:s'):($action==='unpublish'?null:($old['published_at']??null));
            $q=$this->pdo->prepare('INSERT INTO denors_content_records (content_kind,content_key,draft_json,published_json,version,actor_id,updated_at,published_at) VALUES (?,?,?,?,?,?,UTC_TIMESTAMP(),?) ON DUPLICATE KEY UPDATE draft_json=VALUES(draft_json),published_json=VALUES(published_json),version=VALUES(version),actor_id=VALUES(actor_id),updated_at=VALUES(updated_at),published_at=VALUES(published_at)');
            $q->execute([$kind,$key,$draft,$published,(int)$version+1,$actor,$publishedAt]);
            $q=$this->pdo->prepare('INSERT INTO denors_content_revisions (content_kind,content_key,action,before_json,after_json,actor_id,created_at) VALUES (?,?,?,?,?,?,UTC_TIMESTAMP())');
            $q->execute([$kind,$key,$action,json_encode($old??[],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),json_encode(['draft'=>$draft,'published'=>$published],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$actor]);
            (new AdminRepository($this->pdo))->audit('content_'.$action,$actor);$this->pdo->commit();
        }catch(\PDOException $e){if($this->pdo->inTransaction())$this->pdo->rollBack();if($e->getCode()==='23000')throw new \DomainException('Материал сохранён параллельно. Откройте актуальную версию.');throw $e;}
        catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
        finally{$this->pdo->query("SELECT RELEASE_LOCK('denors_content_write')");}
    }
}
