<?php
declare(strict_types=1);
namespace Denors\Admin;

/** A separate cookie/path/storage; never touches the storefront's PHP session. */
class AdminSession implements \Denors\Commerce\SessionStore
{
    public function __construct(private string $directory, private bool $secure) {}
    private function start():void
    {
        if(session_status()===PHP_SESSION_ACTIVE){
            if(session_name()!=='DENORSADMIN')throw new \RuntimeException('Unexpected active session.');
            return;
        }
        if(!is_dir($this->directory)&&!mkdir($this->directory,0700,true))throw new \RuntimeException('Admin session storage unavailable.');
        session_save_path($this->directory);session_name('DENORSADMIN');
        ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');ini_set('session.gc_maxlifetime','28800');
        session_set_cookie_params(['lifetime'=>0,'path'=>'/admin/','secure'=>$this->secure,'httponly'=>true,'samesite'=>'Strict']);
        if(!session_start())throw new \RuntimeException('Admin session unavailable.');
    }
    public function get(string $key,mixed $default=null):mixed{$this->start();return $_SESSION['admin'][$key]??$default;}
    public function set(string $key,mixed $value):void{$this->start();$_SESSION['admin'][$key]=$value;}
    public function rotate():void{$this->start();if(!session_regenerate_id(true))throw new \RuntimeException('Session rotation failed.');}
    public function clear():void{$this->start();$_SESSION=[];$this->rotate();}
}
