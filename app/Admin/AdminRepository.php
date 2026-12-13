<?php
declare(strict_types=1);
namespace Denors\Admin;
use PDO;

final readonly class AdminRepository
{
    public function __construct(private PDO $pdo) {}
    public function byEmail(string $email):?array{$q=$this->pdo->prepare('SELECT * FROM denors_admin_users WHERE email=?');$q->execute([$email]);return $q->fetch(PDO::FETCH_ASSOC)?:null;}
    public function byId(int $id):?array{$q=$this->pdo->prepare('SELECT * FROM denors_admin_users WHERE id=?');$q->execute([$id]);return $q->fetch(PDO::FETCH_ASSOC)?:null;}
    public function audit(string $event,?int $actor=null,?int $target=null):void
    {
        $q=$this->pdo->prepare('INSERT INTO denors_admin_audit (actor_id,event,target_id,created_at) VALUES (?,?,?,UTC_TIMESTAMP())');$q->execute([$actor,$event,$target]);
    }
    public function events():array{return $this->pdo->query('SELECT id,actor_id,event,target_id,created_at FROM denors_admin_audit ORDER BY id DESC LIMIT 50')->fetchAll(PDO::FETCH_ASSOC);}
    public function loggedIn(int $id):void{$q=$this->pdo->prepare('UPDATE denors_admin_users SET last_login_at=UTC_TIMESTAMP() WHERE id=?');$q->execute([$id]);}
    /** Atomic shared DB limit: works across sessions and concurrent workers. */
    public function attempt(string $key,int $limit,int $now):bool
    {
        $bucket=hash('sha256',$key);$this->pdo->beginTransaction();
        try{
            $q=$this->pdo->prepare('INSERT IGNORE INTO denors_admin_login_limits VALUES (?,?,0)');$q->execute([$bucket,$now]);
            $q=$this->pdo->prepare('SELECT window_start,attempts FROM denors_admin_login_limits WHERE bucket=? FOR UPDATE');$q->execute([$bucket]);$row=$q->fetch(PDO::FETCH_ASSOC);
            $start=(int)$row['window_start'];$count=(int)$row['attempts'];if($start<=$now-900){$start=$now;$count=0;}
            $allowed=$count<$limit;
            $q=$this->pdo->prepare('UPDATE denors_admin_login_limits SET window_start=?,attempts=? WHERE bucket=?');$q->execute([$start,min($count+1,$limit),$bucket]);
            $this->pdo->commit();return $allowed;
        }catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }
}
