<?php
declare(strict_types=1);
namespace Denors\Commerce;
final readonly class NativeSession implements SessionStore
{
    public function __construct(private string $directory, private bool $secure) {}
    private function start(): void
    {
        if(session_status()===PHP_SESSION_ACTIVE)return;
        if(!is_dir($this->directory) && !mkdir($this->directory,0700,true))throw new \RuntimeException('Session directory unavailable.');
        session_save_path($this->directory);session_name('DENORSSESSID');
        ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');ini_set('session.gc_maxlifetime','86400');
        session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$this->secure,'httponly'=>true,'samesite'=>'Lax']);
        if(!session_start())throw new \RuntimeException('Session unavailable.');
    }
    public function get(string $key,mixed $default=null):mixed{$this->start();return $_SESSION['denors'][$key]??$default;}
    public function set(string $key,mixed $value):void{$this->start();$_SESSION['denors'][$key]=$value;}
}
