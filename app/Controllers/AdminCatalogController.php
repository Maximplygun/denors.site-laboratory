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
    private function json(array $data,int $status=200):Response
    {
        return new Response(json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$status,
            ['Content-Type'=>'application/json; charset=utf-8']+AdminController::HEADERS);
    }

    public function handle(string $section,string $uri,array $post=[],bool $write=false):Response
    {
        $user=$this->auth->user();if(!$user)return new Response('',303,['Location'=>'/admin/login/']);
        if(!$this->auth->allowed($user,$write?'catalog.write':'catalog.read')){$this->auth->denied($user);return $this->page(['section'=>$section,'denied'=>true],$user,403);}
        if($write&&!$this->auth->validToken($post['csrf']??null))return $this->page(['section'=>$section,'error'=>'Сессия формы устарела. Обновите страницу.'],$user,403);
        parse_str((string)parse_url($uri,PHP_URL_QUERY),$query);$id=$query['id']??null;
        if($id!==null&&(!is_string($id)||($section==='categories'?!preg_match('/\A[a-f0-9]{64}\z/',$id):!preg_match('/\A[1-9][0-9]{0,17}\z/',$id))))return new Response('',404);
        if (!$write && $section==='products' && isset($query['lookup'])) {
            $term=is_string($query['lookup'])?trim($query['lookup']):'';
            if (mb_strlen($term)>120) return $this->json([],400);
            return $this->json(array_values($this->editor->suggestions($term,(int)$id)));
        }
        $new=$section==='products' && $id===null && isset($query['new']);
        $newCategory=$section==='categories' && $id===null && isset($query['new']);
        $attributes=$section==='products' && $id===null && isset($query['attributes']);
        if ($write && $section==='products' && $id!==null && isset($post['operation'])) {
            $operation=is_string($post['operation'])?$post['operation']:'';
            try {
                $result=$this->editor->rowAction((int)$id,$operation,$post,$user['id']);
                if ($operation==='price') return $this->json($result);
                $target=isset($result['id'])?'?id='.$result['id']:'?saved=1';
                return new Response('',303,['Location'=>'/admin/products/'.$target]);
            } catch (ValidationException|\DomainException $e) {
                $message=$e instanceof ValidationException?array_values($e->errors)[0]:$e->getMessage();
                $code=$e instanceof ValidationException?422:409;
                return $operation==='price'?$this->json(['error'=>$message],$code):$this->page(['section'=>$section,'error'=>$message],$user,$code);
            }
        }
        $row=$id===null?null:($section==='products'?$this->editor->product((int)$id):$this->editor->category($id));
        if($id!==null&&$row===null)return new Response('',404);
        if ($newCategory) $row=['key'=>'','name'=>'','version'=>0,'imported'=>[],'published'=>false];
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
                    if (isset($post['preview'])) {
                        $product=$this->editor->product($saved);
                        if ($product['editor']['published']??true) return new Response('',303,['Location'=>$product['original_path']]);
                    }
                    return new Response('',303,['Location'=>'/admin/products/?id='.$saved.(isset($post['editor_form'])?'&saved=1':'').(isset($post['preview'])?'&preview=1':'')]);
                }
                elseif ($section==='categories' && ($newCategory || $id!==null)) $id=$this->editor->saveCategory($id??'',$post,$user['id']);
                elseif($id===null)throw new ValidationException(['id'=>'Выберите существующую запись.']);
                return new Response('',303,['Location'=>'/admin/'.$section.'/'.($id!==null?'?id='.$id:'')]);
            }catch(ValidationException $e){$error=$e->getMessage();$errors=$e->errors;$status=422;}
            catch(\DomainException $e){$error=$e->getMessage();$status=409;}
        }
        $categories=$this->editor->categories();$makers=$this->editor->manufacturers();
        $data=['newCategory'=>$newCategory,'section'=>$section,'row'=>$row,'categories'=>$categories,'manufacturers'=>$makers,'error'=>$error,'errors'=>$errors,'values'=>$write?$post:null];
        if ($section==='products') {
            $tree=new \Denors\Catalog\CategoryTree($categories);
            $data['options']=[];
            $walk=function(?string $parent,int $level) use (&$walk,&$data,$tree):void {
                foreach ($tree->children($parent) as $cat) {
                    if (isset($data['options'][$cat['key']])) continue;
                    $data['options'][$cat['key']]=str_repeat('　',$level).($level?'↳ ':'').$cat['name'];
                    $walk($cat['key'],$level+1);
                }
            };
            $walk(null,0);
            $data['parents']=[];
            foreach ($categories as $cat) $data['parents'][$cat['key']]=array_column($tree->ancestors($cat['key']),'key');
            $data+=['definitions'=>$this->editor->attributes(),'attributesPage'=>$attributes,'newProduct'=>$new,
                'saved'=>!$write&&isset($query['saved']),'preview'=>isset($query['preview']),'gallery'=>$this->editor->gallery((int)$id)];
        }
        if ($section==='categories' && $row) {
            $data['overrides']=$this->editor->categoryOverrides($row['key']);
        }
        if ($section==='products' && $row) {
            if ($id && ($row['editor']['published']??true)) $data['defaults']=$this->editor->seoDefaults((int)$id,$categories);
            $selected=[];
            foreach (['related','compatible','accessories'] as $group) {
                $raw=$post[$group]??'';
                $ids=$write?preg_split('/[\s,]+/',is_string($raw)?substr($raw,0,500):'',-1,PREG_SPLIT_NO_EMPTY):($row['editor'][$group]??[]);
                $data['links'][$group]=array_unique(array_map('intval',$ids));
                $selected=array_merge($selected,$data['links'][$group]);
            }
            $data['chosen']=$selected?$this->editor->suggestions('',(int)$id,array_unique($selected)):[];
        }
        if($section==='products'&&$row===null&&!$attributes){
            $q=$query['q']??'';if(!is_string($q)||!mb_check_encoding($q,'UTF-8')||mb_strlen($q)>120)return $this->page(['section'=>$section,'error'=>'Запрос до 120 символов.'],$user,400);
            $key=$query['category']??'';
            $page=$query['page']??'1';
            if (!is_string($key)||($key!==''&&!in_array($key,array_column($categories,'key'),true))
                || !is_string($page)||!ctype_digit($page)||(int)$page<1) return new Response('',400);
            $tree=new \Denors\Catalog\CategoryTree($categories);
            $exact=isset($query['exact']);
            $keys=$key===''?[]:($exact?[$key]:$tree->descendants($key));
            $data+=$this->editor->listing(trim($q),$keys,(int)$page,isset($query['archive']))+compact('key','exact');
            if ($data['page']!==(int)$page) return new Response('',404);
        }
        return $this->page($data,$user,$status);
    }
}
