<?php
declare(strict_types=1);
namespace Denors\Admin;

final readonly class AdminAuth
{
    public const ROLES=['administrator','editor','manager'];
    public function __construct(private AdminSession $session,private AdminRepository $repository){}
    public function token():string{$token=$this->session->get('csrf');if(!is_string($token)){$token=bin2hex(random_bytes(32));$this->session->set('csrf',$token);}return $token;}
    public function validToken(mixed $token):bool{return is_string($token)&&hash_equals($this->token(),$token);}
    public function user():?array
    {
        $id=$this->session->get('user_id');if(!is_int($id))return null;
        $now=time();$user=$this->repository->byId($id);
        if(!$user||!(int)$user['active']||!in_array($user['role'],self::ROLES,true)||(int)$user['auth_version']!==$this->session->get('version')||$now-$this->session->get('login_at',0)>=28800||$now-$this->session->get('seen_at',0)>=1800){
            $this->repository->audit('session_revoked',$id);$this->session->clear();return null;
        }
        $this->session->set('seen_at',$now);
        return ['id'=>(int)$user['id'],'email'=>$user['email'],'role'=>$user['role']];
    }
    public function allowed(array $user,string $permission):bool
    {
        // Deny by default. Future modules must explicitly declare their permissions.
        return match($permission){'dashboard','catalog.read','content.read'=>in_array($user['role']??'',self::ROLES,true),'requests.read','requests.write'=>in_array($user['role']??'',['administrator','manager'],true),'security.audit','content.publish','contacts.write','seo.publish'=>($user['role']??'')==='administrator','seo.read','seo.write','catalog.write','content.write'=>in_array($user['role']??'',['administrator','editor'],true),default=>false};
    }
    /** Returns HTTP status; account existence is never disclosed. */
    public function login(mixed $email,mixed $password,string $ip):int
    {
        $email=is_string($email)?strtolower(trim($email)):'';
        if(strlen($email)>254||!filter_var($email,FILTER_VALIDATE_EMAIL)||!is_string($password)||strlen($password)>72||$password===''||str_contains($password,"\0"))return 422;
        $now=time();
        foreach([['ip:'.$ip,50],['pair:'.$ip.'|'.$email,5],['email:'.$email,10]] as [$key,$limit]){
            if(!$this->repository->attempt($key,$limit,$now)){$this->repository->audit('login_limited');return 429;}
        }
        $user=$this->repository->byEmail($email);
        // Valid fixed dummy hash keeps unknown-account verification on the same path.
        $hash=$user['password_hash']??'$2y$12$vKFqD9kWrS7N3rh2VctC1uCSCfOi1dsJ1YSwXeCZHUP9iLJ2sEKSe';
        $valid=password_verify($password,$hash);
        if(!$valid||!$user||!(int)$user['active']||!in_array($user['role'],self::ROLES,true)){$this->repository->audit('login_failed');return 422;}
        $this->session->clear();$now=time();
        foreach(['user_id'=>(int)$user['id'],'version'=>(int)$user['auth_version'],'login_at'=>$now,'seen_at'=>$now] as $key=>$value)$this->session->set($key,$value);
        $this->repository->loggedIn((int)$user['id']);$this->repository->audit('login_succeeded',(int)$user['id']);return 303;
    }
    public function logout():void{$user=$this->user();$this->repository->audit('logout',$user['id']??null);$this->session->clear();}
    public function audit():array{return $this->repository->events();}
    public function denied(?array $user):void{$this->repository->audit('access_denied',$user['id']??null);}
}
