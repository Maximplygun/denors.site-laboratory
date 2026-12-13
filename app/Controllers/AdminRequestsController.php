<?php
declare(strict_types=1);
namespace Denors\Controllers;

use Denors\Admin\{AdminAuth,RequestDesk,ContactSettings};
use Denors\Commerce\ValidationException;
use Denors\Support\View;
use Denors\Http\Response;

final readonly class AdminRequestsController
{
    public function __construct(private View $view,private AdminAuth $auth,private RequestDesk $desk,private ContactSettings $settings){}
    public function handle(string $section,string $uri,array $post=[],bool $write=false):Response
    {
        $user=$this->auth->user();if(!$user)return new Response('',303,['Location'=>'/admin/login/']);
        $settings=$section==='settings';$permission=$settings?'contacts.write':($write?'requests.write':'requests.read');
        $data=['user'=>$user,'csrf'=>$this->auth->token(),'section'=>$section];
        if(!$this->auth->allowed($user,$permission)){$this->auth->denied($user);return $this->page($data+['denied'=>true],403);}
        if($write&&!$this->auth->validToken($post['csrf']??null))return $this->page($data+['error'=>'Сессия формы устарела. Обновите страницу.'],403);
        parse_str((string)parse_url($uri,PHP_URL_QUERY),$query);
        $kind=$query['type']??'order';$status=$query['status']??'';$page=$query['page']??'1';$id=$query['id']??null;
        if(!$settings&&(!is_string($kind)||!isset(RequestDesk::KINDS[$kind])||!is_string($status)||($status!==''&&!isset(RequestDesk::STATUSES[$status]))||!is_string($page)||!preg_match('/\A[1-9][0-9]{0,5}\z/',$page)||($id!==null&&(!is_string($id)||!preg_match('/\A[1-9][0-9]{0,17}\z/',$id)))))return new Response('',404);
        $new=!$settings&&($query['new']??null)==='1';
        if($new&&($kind!=='inquiry'||$id!==null))return new Response('',404);
        $data+=['kind'=>$kind,'filter'=>$status,'page'=>(int)$page,'new'=>$new];$responseStatus=200;
        if($write){
            try{
                if($settings){$this->settings->save($post,$user['id']);$location='/admin/contact-settings/';}
                elseif($new){$id=(string)$this->desk->createInquiry($post,$user['id']);$location='/admin/requests/?type=inquiry&id='.$id;}
                elseif($id!==null){$this->desk->update($kind,(int)$id,$post,$user['id']);$location='/admin/requests/?'.http_build_query(['type'=>$kind,'id'=>$id]);}
                else return new Response('',400);
                return new Response('',303,['Location'=>$location]);
            }catch(ValidationException $e){$data+=['error'=>'Проверьте поля формы.','errors'=>$e->errors,'values'=>$post];$responseStatus=422;}
            catch(\UnexpectedValueException $e){return $this->page($data+['error'=>$e->getMessage()],403);}
            catch(\OutOfBoundsException){return new Response('',404);}
            catch(\DomainException $e){$data+=['error'=>$e->getMessage(),'values'=>$post];$responseStatus=409;}
        }
        if($settings)$data+=['settings'=>$this->settings->current(),'revisions'=>$this->settings->history()];
        elseif($new)$data+=['submissionKey'=>is_string($post['submission_key']??null)&&preg_match('/\A[a-f0-9]{64}\z/',$post['submission_key'])?$post['submission_key']:bin2hex(random_bytes(32))];
        elseif($id!==null){$entry=$this->desk->get($kind,(int)$id);if(!$entry)return new Response('',404);$data+=['entry'=>$entry];}
        else $data+=['listing'=>$this->desk->listing($kind,$status,(int)$page),'summary'=>$this->desk->summary()];
        return $this->page($data,$responseStatus);
    }
    private function page(array $data,int $status):Response
    {
        return new Response($this->view->render('pages/admin-requests',$data),$status,AdminController::HEADERS);
    }
}
