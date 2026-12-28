<?php
declare(strict_types=1);
namespace Denors\Controllers;
use Denors\Admin\{AdminAuth,CatalogEditor};
use Denors\Commerce\ValidationException;
use Denors\Http\Response;
use Denors\Support\View;

final readonly class AdminCatalogController
{
    public function __construct(private View $view,private AdminAuth $auth,private CatalogEditor $editor){}
    private function page(array $data,array $user,int $status=200):Response
    {
        return new Response($this->view->render('pages/admin-catalog',$data+['user'=>$user,'canWrite'=>$this->auth->allowed($user,'catalog.write'),'csrf'=>$this->auth->token()]),$status,AdminController::HEADERS);
    }
    public function handle(string $section,string $uri,array $post=[],bool $write=false):Response
    {
        $user=$this->auth->user();if(!$user)return new Response('',303,['Location'=>'/admin/login/']);
        if(!$this->auth->allowed($user,$write?'catalog.write':'catalog.read')){$this->auth->denied($user);return $this->page(['section'=>$section,'denied'=>true],$user,403);}
        if($write&&!$this->auth->validToken($post['csrf']??null))return $this->page(['section'=>$section,'error'=>'Сессия формы устарела. Обновите страницу.'],$user,403);
        parse_str((string)parse_url($uri,PHP_URL_QUERY),$query);$id=$query['id']??null;
        if($id!==null&&(!is_string($id)||($section==='categories'?!preg_match('/\A[a-f0-9]{64}\z/',$id):!preg_match('/\A[1-9][0-9]{0,17}\z/',$id))))return new Response('',404);
        $new=$section==='products' && $id===null && isset($query['new']);
        $attributes=$section==='products' && $id===null && isset($query['attributes']);
        $row=$id===null?null:($section==='products'?$this->editor->product((int)$id):$this->editor->category($id));
        if($id!==null&&$row===null)return new Response('',404);
        if ($new) $row=['source_id'=>0,'name'=>'','sku'=>'','original_path'=>'','seo_title'=>'','seo_description'=>'','h1'=>'',
            'description_text'=>'','price_kopecks'=>null,'stock_status'=>'outofstock','manufacturer_id'=>null,'specifications'=>[],
            'categories'=>[],'version'=>0,'imported'=>[],'editor'=>['published'=>false]];
        $error=null;$errors=[];$status=200;
        if($write){
            try{
                if($section==='manufacturers')$this->editor->saveManufacturer($post,$user['id']);
                elseif ($attributes) {
                    $this->editor->saveAttribute($post,$user['id']);
                    return new Response('',303,['Location'=>'/admin/products/?attributes=1&saved=1']);
                }
                elseif ($section==='products' && ($new || $id!==null)) {
                    $saved=$this->editor->saveProduct((int)$id,$post,$user['id']);
                    return new Response('',303,['Location'=>'/admin/products/?id='.$saved.(isset($post['editor_form'])?'&saved=1':'').(isset($post['preview'])?'&preview=1':'')]);
                }
                elseif($id===null)throw new ValidationException(['id'=>'Выберите существующую запись.']);
                else $this->editor->saveCategory($id,$post,$user['id']);
                return new Response('',303,['Location'=>'/admin/'.$section.'/'.($id!==null?'?id='.$id:'')]);
            }catch(ValidationException $e){$error=$e->getMessage();$errors=$e->errors;$status=422;}
            catch(\DomainException $e){$error=$e->getMessage();$status=409;}
        }
        $categories=$this->editor->categories();$makers=$this->editor->manufacturers();
        $data=['section'=>$section,'row'=>$row,'categories'=>$categories,'manufacturers'=>$makers,'error'=>$error,'errors'=>$errors,'values'=>$write?$post:null];
        if ($section==='products') {
            $data+=['definitions'=>$this->editor->attributes(),'attributesPage'=>$attributes,'newProduct'=>$new,
                'saved'=>!$write&&isset($query['saved']),'preview'=>isset($query['preview']),'gallery'=>$this->editor->gallery((int)$id)];
        }
        if($section==='products'&&$row===null&&!$attributes){
            $q=$query['q']??'';if(!is_string($q)||!mb_check_encoding($q,'UTF-8')||mb_strlen($q)>120)return $this->page(['section'=>$section,'error'=>'Запрос до 120 символов.'],$user,400);
            $all=$this->editor->products();$makerNames=array_column($makers,'name','id');$needle=mb_strtolower(trim($q));
            if($needle!=='')$all=array_values(array_filter($all,static fn($p)=>str_contains(mb_strtolower($p['name'].' '.$p['sku'].' '.$p['source_id'].' '.($makerNames[$p['manufacturer_id']??0]??'')),$needle)));
            $pages=max(1,(int)ceil(count($all)/30));$page=$query['page']??'1';if(!is_string($page)||!ctype_digit($page)||(int)$page<1||(int)$page>$pages)return new Response('',404);
            $data+=['products'=>array_slice($all,((int)$page-1)*30,30),'page'=>(int)$page,'pages'=>$pages,'total'=>count($all),'q'=>$q];
        }
        return $this->page($data,$user,$status);
    }
}
