<?php
declare(strict_types=1);
namespace Denors\Controllers;
use Denors\Admin\{AdminAuth,ContentEditor};
use Denors\Content\{ContentRegistry,ContentBlocks};
use Denors\Commerce\ValidationException;
use Denors\Support\View;
use Denors\Http\Response;

final readonly class AdminContentController
{
    public function __construct(private View $view,private AdminAuth $auth,private ContentEditor $editor){}
    private function page(array $data,array $user,int $status=200):Response
    {
        return new Response($this->view->render('pages/admin-content',$data+['user'=>$user,'csrf'=>$this->auth->token(),'canWrite'=>$this->auth->allowed($user,'content.write'),'canPublish'=>$this->auth->allowed($user,'content.publish')]),$status,AdminController::HEADERS);
    }
    public function handle(string $uri,array $post=[],bool $write=false):Response
    {
        $user=$this->auth->user();if(!$user)return new Response('',303,['Location'=>'/admin/login/']);
        parse_str((string)parse_url($uri,PHP_URL_QUERY),$query);$kind=$query['type']??'page';
        if(!is_string($kind)||!in_array($kind,ContentRegistry::KINDS,true))return new Response('',404);
        $publish=in_array($post['action']??null,['publish','unpublish'],true);
        if(!$this->auth->allowed($user,$write?($publish?'content.publish':'content.write'):'content.read')){$this->auth->denied($user);return $this->page(['kind'=>$kind,'denied'=>true],$user,403);}
        if($write&&!$this->auth->validToken($post['csrf']??null))return $this->page(['kind'=>$kind,'error'=>'Сессия формы устарела. Обновите страницу.'],$user,403);
        $key=$query['key']??null;$new=($query['new']??null)==='1';
        if($key!==null&&(!is_string($key)||!preg_match('/\A[a-f0-9]{64}\z/',$key)))return new Response('',404);
        if($new){if($write||!in_array($kind,ContentRegistry::CUSTOM,true))return new Response('',404);$key=bin2hex(random_bytes(32));}
        if($key===null){if($write)return new Response('',400);return $this->page(['kind'=>$kind,'listing'=>$this->editor->listing($kind)],$user);}
        $entry=$this->editor->get($kind,$key,$new||$write);if(!$entry)return new Response('',404);
        $data=['kind'=>$kind,'entry'=>$entry];$status=200;
        if($write){
            try{$this->editor->save($kind,$key,$post,$user['id']);return new Response('',303,['Location'=>'/admin/content/?'.http_build_query(['type'=>$kind,'key'=>$key])]);}
            catch(ValidationException $e){$data+=['error'=>$e->getMessage(),'errors'=>$e->errors,'values'=>$post];$status=422;}
            catch(\UnexpectedValueException $e){$data+=['error'=>$e->getMessage()];$status=403;}
            catch(\DomainException $e){$data+=['error'=>$e->getMessage(),'values'=>$post];$status=409;}
        }
        if(!$write&&($query['preview']??'')==='1')$data+=['preview'=>true,'previewBlocks'=>ContentBlocks::parse($entry['values']['body_text']??'')];
        return $this->page($data,$user,$status);
    }
}
