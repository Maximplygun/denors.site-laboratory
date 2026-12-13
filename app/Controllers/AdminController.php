<?php
declare(strict_types=1);
namespace Denors\Controllers;
use Denors\Admin\AdminAuth;
use Denors\Http\Response;
use Denors\Support\View;

final readonly class AdminController
{
    public const HEADERS=['Content-Security-Policy'=>"default-src 'self'; style-src 'self'; img-src 'self'; script-src 'self'; object-src 'none'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'",'X-Frame-Options'=>'DENY'];
    public function __construct(private View $view,private AdminAuth $auth,private ?\Denors\Admin\RequestDesk $desk=null){}
    private function page(array $data=[],int $status=200):Response{return new Response($this->view->render('pages/admin',$data+['csrf'=>$this->auth->token()]),$status,self::HEADERS);}
    public function login(array $post=[],bool $submitted=false):Response
    {
        if($submitted&&!$this->auth->validToken($post['csrf']??null))return $this->page(['error'=>'Сессия формы устарела. Повторите вход.'],403);
        if($this->auth->user())return new Response('',303,['Location'=>'/admin/']);
        if(!$submitted)return $this->page();
        $ip=$_SERVER['REMOTE_ADDR']??'local';
        $status=$this->auth->login($post['email']??null,$post['password']??null,$ip);
        if($status===303)return new Response('',303,['Location'=>'/admin/']);
        $response=$this->page(['error'=>$status===429?'Слишком много попыток. Повторите вход через 15 минут.':'Не удалось войти. Проверьте данные.'],$status);
        return $status===429?new Response($response->body,429,['Retry-After'=>'900']+$response->headers):$response;
    }
    public function dashboard(bool $audit=false):Response
    {
        $user=$this->auth->user();if(!$user)return new Response('',303,['Location'=>'/admin/login/']);
        if(!$this->auth->allowed($user,$audit?'security.audit':'dashboard')){$this->auth->denied($user);return $this->page(['user'=>$user,'denied'=>true],403);}
        return $this->page(['user'=>$user,'events'=>$audit?$this->auth->audit():null,'requestSummary'=>!$audit&&$this->desk!==null&&$this->auth->allowed($user,'requests.read')?$this->desk->summary():null]);
    }
    public function logout(array $post):Response
    {
        if(!$this->auth->validToken($post['csrf']??null))return $this->page(['error'=>'Сессия формы устарела.'],403);
        $this->auth->logout();return new Response('',303,['Location'=>'/admin/login/']);
    }
}
