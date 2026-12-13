<?php
declare(strict_types=1);
namespace Denors\Controllers;
use Denors\Admin\{AdminAuth,SeoEditor};
use Denors\Seo\SeoRegistry;
use Denors\Content\ContentBlocks;
use Denors\Commerce\ValidationException;
use Denors\Support\{View,SiteUrl};
use Denors\Http\Response;

final readonly class AdminSeoController
{
    public function __construct(private View $view,private AdminAuth $auth,private SeoEditor $editor,private SiteUrl $siteUrl){}
    private function page(array $data,array $user,int $status=200):Response
    {
        return new Response($this->view->render('pages/admin-seo',$data+['user'=>$user,'csrf'=>$this->auth->token(),'siteUrl'=>$this->siteUrl,'canPublish'=>$this->auth->allowed($user,'seo.publish')]),$status,AdminController::HEADERS);
    }
    public function handle(string $uri,array $post=[],bool $write=false):Response
    {
        $user=$this->auth->user();if(!$user)return new Response('',303,['Location'=>'/admin/login/']);
        $publish=in_array($post['action']??null,['publish','unpublish'],true);
        if(!$this->auth->allowed($user,$write?($publish?'seo.publish':'seo.write'):'seo.read')){$this->auth->denied($user);return $this->page(['denied'=>true],$user,403);}
        if($write&&!$this->auth->validToken($post['csrf']??null))return $this->page(['error'=>'Сессия формы устарела. Обновите страницу.'],$user,403);
        parse_str((string)parse_url($uri,PHP_URL_QUERY),$query);$key=$query['key']??null;
        if($key===null){
            if($write)return new Response('',400);
            $kind=$query['type']??'';$search=$query['q']??'';$page=$query['page']??'1';$issues=$query['issues']??'';
            if(!is_string($kind)||($kind!==''&&!isset(SeoRegistry::KINDS[$kind]))||!is_string($search)||!mb_check_encoding($search,'UTF-8')||mb_strlen($search)>200||!is_string($page)||!preg_match('/\A[1-9][0-9]{0,5}\z/',$page)||!in_array($issues,['','1'],true))return new Response('',404);
            $all=$this->editor->listing();$rows=array_values(array_filter($all,static fn($e)=>($kind===''||$e['kind']===$kind)&&($search===''||mb_stripos($e['label'].' '.$e['path'],$search)!==false)&&($issues!=='1'||$e['warnings']!==[])));
            return $this->page(['listing'=>array_slice($rows,((int)$page-1)*25,25),'total'=>count($rows),'page'=>(int)$page,'filters'=>['type'=>$kind,'q'=>$search,'issues'=>$issues],'issueCount'=>count(array_filter($all,static fn($e)=>$e['warnings']!==[]))],$user);
        }
        if(!is_string($key)||!preg_match('/\A[a-f0-9]{64}\z/',$key))return new Response('',404);
        $entry=$this->editor->get($key);if(!$entry)return new Response('',404);$data=['entry'=>$entry];$status=200;
        if($write){
            try{$this->editor->save($key,$post,$user['id']);return new Response('',303,['Location'=>'/admin/seo/?key='.$key]);}
            catch(ValidationException $e){$data+=['errors'=>$e->errors,'error'=>'Проверьте поля формы.','values'=>$post];$status=422;}
            catch(\UnexpectedValueException $e){$data+=['error'=>$e->getMessage()];$status=403;}
            catch(\OutOfBoundsException){return new Response('',404);}
            catch(\DomainException $e){$data+=['error'=>$e->getMessage(),'values'=>$post];$status=409;}
        }
        if(!$write&&($query['preview']??null)==='1')$data+=['preview'=>true,'previewBlocks'=>ContentBlocks::parse($entry['values']['body_text'])];
        return $this->page($data,$user,$status);
    }
}
