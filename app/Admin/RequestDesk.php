<?php
declare(strict_types=1);
namespace Denors\Admin;

use Denors\Commerce\ValidationException;
use PDO;

/** Private workflow alongside immutable customer submissions. Never edits price snapshots. */
final readonly class RequestDesk
{
    public const KINDS=['order'=>'Заказы','estimate'=>'Сметы','inquiry'=>'Обращения'];
    public const STATUSES=['new'=>'Новое','in_progress'=>'В работе','waiting'=>'Ожидает ответа','completed'=>'Завершено','cancelled'=>'Отменено'];
    public const CHANNELS=['phone'=>'Телефон','email'=>'Почта','telegram'=>'Telegram','max'=>'MAX','vk'=>'ВКонтакте','other'=>'Другое'];
    public function __construct(private PDO $pdo) {}
    private function table(string $kind):string
    {
        return match($kind){'order'=>'denors_orders','estimate'=>'denors_estimates','inquiry'=>'denors_inquiries',default=>throw new \InvalidArgumentException('Unknown request kind.')};
    }
    public function summary():array
    {
        $result=[];
        foreach(self::KINDS as $kind=>$label){
            $table=$this->table($kind);
            $q=$this->pdo->prepare("SELECT COALESCE(w.status,'new') state,COUNT(*) total FROM $table s LEFT JOIN denors_request_workflow w ON w.request_kind=? AND w.request_id=s.id GROUP BY state");
            $q->execute([$kind]);$result[$kind]=['label'=>$label,'counts'=>$q->fetchAll(PDO::FETCH_KEY_PAIR)];
        }
        return $result;
    }
    public function listing(string $kind,string $status,int $page):array
    {
        $table=$this->table($kind);
        if($status!==''&&!isset(self::STATUSES[$status]))throw new \InvalidArgumentException('Unknown status.');
        $join=" FROM $table s LEFT JOIN denors_request_workflow w ON w.request_kind=? AND w.request_id=s.id";
        $where=$status===''?'':" WHERE COALESCE(w.status,'new')=?";
        $args=[$kind];if($status!=='')$args[]=$status;
        $q=$this->pdo->prepare('SELECT COUNT(*)'.$join.$where);$q->execute($args);$total=(int)$q->fetchColumn();
        $offset=($page-1)*25;
        $source=$kind==='inquiry'?"CASE WHEN s.channel='test_web' THEN 'test_web' ELSE 'manual' END" :"s.status";
        $q=$this->pdo->prepare("SELECT s.id,s.customer_name,s.created_at,$source source_status,COALESCE(w.status,'new') workflow_status".$join.$where." ORDER BY s.id DESC LIMIT 25 OFFSET $offset");$q->execute($args);
        return ['rows'=>$q->fetchAll(PDO::FETCH_ASSOC),'total'=>$total];
    }
    public function get(string $kind,int $id,bool $lock=false):?array
    {
        $table=$this->table($kind);
        // Public/submission tokens deliberately never enter admin rendering.
        $extra=match($kind){'order'=>',items_json,known_total_kopecks,price_pending,status source_status','estimate'=>',snapshot_json,known_total_kopecks,price_pending,status source_status',default=>",channel,source_note,CASE WHEN channel='test_web' THEN 'test_web' ELSE 'manual' END source_status"};
        $q=$this->pdo->prepare("SELECT id,customer_name,phone,email,comment,created_at$extra FROM $table WHERE id=?".($lock?' FOR UPDATE':''));$q->execute([$id]);$row=$q->fetch(PDO::FETCH_ASSOC);
        if(!$row)return null;
        if ($kind === 'inquiry' && $row['channel'] === 'test_web') {
            $context = $this->pdo->prepare('SELECT web_context FROM denors_inquiries WHERE id=?');
            $context->execute([$id]);
            $row['web'] = json_decode($context->fetchColumn(), true, flags:JSON_THROW_ON_ERROR);
        }
        $q=$this->pdo->prepare('SELECT status,version,updated_at FROM denors_request_workflow WHERE request_kind=? AND request_id=?'.($lock?' FOR UPDATE':''));$q->execute([$kind,$id]);$state=$q->fetch(PDO::FETCH_ASSOC);
        $row['workflow_status']=$state['status']??'new';$row['version']=(int)($state['version']??0);
        if($kind==='order')$row['snapshot']=['items'=>json_decode($row['items_json'],true,flags:JSON_THROW_ON_ERROR)];
        if($kind==='estimate')$row['snapshot']=json_decode($row['snapshot_json'],true,flags:JSON_THROW_ON_ERROR);
        $q=$this->pdo->prepare('SELECT actor_id,old_status,new_status,note,created_at FROM denors_request_events WHERE request_kind=? AND request_id=? ORDER BY id DESC');$q->execute([$kind,$id]);$row['events']=$q->fetchAll(PDO::FETCH_ASSOC);
        return $row;
    }
    public static function text(array $data,string $key,int $max,bool $required=false):string
    {
        $value=$data[$key]??'';
        if(!is_string($value)||!mb_check_encoding($value,'UTF-8')||mb_strlen($value)>$max||preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$value)||($required&&trim($value)===''))throw new ValidationException([$key=>'Проверьте заполнение, длину и формат поля.']);
        return trim($value);
    }
    public static function version(mixed $value):int
    {
        if(!is_string($value)||!preg_match('/\A(?:0|[1-9][0-9]{0,8})\z/',$value))throw new ValidationException(['version'=>'Откройте актуальную форму.']);
        return (int)$value;
    }
    public function update(string $kind,int $id,array $post,int $actor):void
    {
        $this->table($kind);$version=self::version($post['version']??null);
        $status=self::text($post,'status',32,true);if(!isset(self::STATUSES[$status]))throw new ValidationException(['status'=>'Выберите статус.']);
        $note=self::text($post,'note',4000);
        $this->pdo->beginTransaction();
        try{
            $this->guard($actor);$old=$this->get($kind,$id,true);
            if(!$old)throw new \OutOfBoundsException('Заявка не найдена.');
            if($old['version']!==$version)throw new \DomainException('Заявка уже изменена. Откройте актуальную карточку и сравните данные.');
            if($old['workflow_status']===$status&&$note==='')throw new ValidationException(['note'=>'Измените статус или добавьте комментарий.']);
            $q=$this->pdo->prepare('INSERT INTO denors_request_workflow (request_kind,request_id,status,version,updated_at) VALUES (?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE status=VALUES(status),version=VALUES(version),updated_at=VALUES(updated_at)');$q->execute([$kind,$id,$status,$version+1]);
            $this->event($kind,$id,$actor,$old['workflow_status'],$status,$note);
            (new AdminRepository($this->pdo))->audit('request_updated',$actor);$this->pdo->commit();
        }catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }
    public function webReady(): bool
    {
        return (bool)$this->pdo->query("SHOW COLUMNS FROM denors_inquiries LIKE 'web_context'")->fetch();
    }
    public function saveTestInquiry(string $key, array $customer, array $context): void
    {
        $insert = $this->pdo->prepare("INSERT INTO denors_inquiries
            (submission_key,customer_name,phone,email,comment,channel,source_note,web_context,created_at)
            VALUES (?,?,?,?,?,'test_web',?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE id=id");
        $insert->execute([$key,$customer['name'],$customer['phone'],$customer['email'] ?: null,
            $customer['comment'],'Тестовая форма сайта · согласие подтверждено',
            json_encode($context, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
    }
    public function createInquiry(array $post,int $actor):int
    {
        $key=self::text($post,'submission_key',64,true);if(!preg_match('/\A[a-f0-9]{64}\z/',$key))throw new ValidationException(['submission_key'=>'Откройте форму заново.']);
        $name=self::text($post,'customer_name',120,true);$phone=self::text($post,'phone',40);$email=self::text($post,'email',254);$comment=self::text($post,'comment',4000,true);$source=self::text($post,'source_note',500,true);$channel=self::text($post,'channel',32,true);
        if(!isset(self::CHANNELS[$channel]))throw new ValidationException(['channel'=>'Выберите канал.']);
        if($phone!==''&&(!preg_match('/\A\+?[0-9 ()\p{Pd}\p{Zs}]+\z/u',$phone)||!preg_match('/\A[0-9]{10,15}\z/',preg_replace('/\D/','',$phone))))throw new ValidationException(['phone'=>'Проверьте номер телефона.']);
        if($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))throw new ValidationException(['email'=>'Проверьте почту.']);
        $this->pdo->beginTransaction();
        try{
            $this->guard($actor);$q=$this->pdo->prepare('SELECT id FROM denors_inquiries WHERE submission_key=?');$q->execute([$key]);$id=$q->fetchColumn();
            if($id!==false){$this->pdo->commit();return (int)$id;}
            $q=$this->pdo->prepare('INSERT INTO denors_inquiries (submission_key,customer_name,phone,email,comment,channel,source_note,actor_id,created_at) VALUES (?,?,?,?,?,?,?,?,UTC_TIMESTAMP())');$q->execute([$key,$name,$phone,$email!==''?$email:null,$comment,$channel,$source,$actor]);$id=(int)$this->pdo->lastInsertId();
            $this->event('inquiry',$id,$actor,'','new','Обращение зарегистрировано вручную.');(new AdminRepository($this->pdo))->audit('inquiry_created',$actor);$this->pdo->commit();return $id;
        }catch(\Throwable $e){
            if($this->pdo->inTransaction())$this->pdo->rollBack();
            if($e instanceof \PDOException&&$e->getCode()==='23000'){
                $q=$this->pdo->prepare('SELECT id FROM denors_inquiries WHERE submission_key=?');$q->execute([$key]);$id=$q->fetchColumn();
                if($id!==false)return (int)$id;
            }
            throw $e;
        }
    }
    private function event(string $kind,int $id,int $actor,string $old,string $new,string $note):void
    {
        $q=$this->pdo->prepare('INSERT INTO denors_request_events (request_kind,request_id,actor_id,old_status,new_status,note,created_at) VALUES (?,?,?,?,?,?,UTC_TIMESTAMP())');$q->execute([$kind,$id,$actor,$old,$new,$note]);
    }
    private function guard(int $actor):void
    {
        $q=$this->pdo->prepare('SELECT role,active FROM denors_admin_users WHERE id=? FOR UPDATE');$q->execute([$actor]);$user=$q->fetch(PDO::FETCH_ASSOC);
        if(!$user||!(int)$user['active']||!in_array($user['role'],['administrator','manager'],true))throw new \UnexpectedValueException('Недостаточно прав для обработки заявок.');
    }
}
