<?php
declare(strict_types=1);
namespace Denors\Estimate;
use Denors\Commerce\{Cart,Customer,SessionStore,ValidationException};

final readonly class EstimateFlow
{
    public function __construct(private SessionStore $session,private EstimateRepository $repository,private array $services) {}
    public function token(): string
    {
        $token=$this->session->get('csrf');if(!is_string($token)){$token=bin2hex(random_bytes(32));$this->session->set('csrf',$token);}return $token;
    }
    public function validToken(mixed $token):bool{return is_string($token)&&hash_equals($this->token(),$token);}
    public function selection():array{$items=$this->session->get('estimate_items',[]);return is_array($items)?$items:[];}
    public function summary():array
    {
        $items=$this->repository->items($this->selection());$blocked=false;
        foreach($items as $item)if(in_array($item['stock_status'],['missing','outofstock'],true))$blocked=true;
        $signature=Cart::signature($items);$key=$this->session->get('estimate_key');
        if(!is_string($key)||$signature!==$this->session->get('estimate_signature')){$key=bin2hex(random_bytes(32));$this->session->set('estimate_key',$key);$this->session->set('estimate_signature',$signature);}
        return ['items'=>$items,'images'=>$this->repository->thumbnails($this->selection()),'blocked'=>$blocked,'services'=>$this->services,'csrf'=>$this->token(),'submission_key'=>$key,'snapshot'=>$signature,'formPrefix'=>'estimate']+Cart::totals($items);
    }
    public function change(array $post):void
    {
        $id=Cart::productId($post['product_id']??null);$items=$this->selection();$action=$post['action']??'';
        if($action==='remove')unset($items[$id]);
        elseif(in_array($action,['add','update'],true)){
            $quantity=Cart::quantity($post['quantity']??null);
            if ($action === 'add') {
                $initial = ($post['quantity_source'] ?? '') === 'product' ? $quantity : 1;
                $quantity = $items[$id] ?? $initial;
            }
            $item=$this->repository->items([$id=>$quantity])[0];
            if(in_array($item['stock_status'],['missing','outofstock'],true))throw new \InvalidArgumentException('Товар сейчас недоступен.');
            if($action==='add'&&isset($items[$id]))return;
            $items=Cart::update($items,$id,$quantity,false);
        }else throw new \InvalidArgumentException('Некорректное действие со сметой.');
        $this->session->set('estimate_items',$items);$this->session->set('estimate_key',null);$this->session->set('estimate_signature',null);
    }
    public function submit(array $post,?array $catalogContext=null):void
    {
        $key=$post['submission_key']??null;$signature=$post['snapshot']??null;
        if(!is_string($key)||!preg_match('/\A[a-f0-9]{64}\z/',$key)||!is_string($signature)||!preg_match('/\A[a-f0-9]{64}\z/',$signature))throw new \InvalidArgumentException('Форма устарела. Проверьте смету.');
        if(hash_equals((string)$this->session->get('estimate_last',''),$key)&&$this->session->get('estimate_receipt'))return;
        if(!hash_equals((string)$this->session->get('estimate_key',''),$key)||!hash_equals((string)$this->session->get('estimate_signature',''),$signature))throw new \InvalidArgumentException('Состав сметы изменился. Проверьте его перед отправкой.');
        $errors=[];$customer=null;
        try{$customer=Customer::fromArray($post);}catch(ValidationException $e){$errors=$e->errors;}
        $details=[];
        foreach(['object_type'=>120,'object_details'=>2000] as $field=>$limit){$v=$post[$field]??'';if(!is_string($v)||!mb_check_encoding($v,'UTF-8')||mb_strlen($v)>$limit||preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$v))$errors[$field]='Проверьте длину и формат поля.';else $details[$field]=trim($v);}
        if(!isset($errors['object_type'])&&mb_strlen($details['object_type'])<2)$errors['object_type']='Укажите тип объекта.';
        if($errors)throw new ValidationException($errors);
        if($catalogContext!==null)$details['catalog_context']=$catalogContext;
        $ids=$post['services']??[];
        if(!is_array($ids)||!array_is_list($ids)||count($ids)>count($this->services))throw new \InvalidArgumentException('Проверьте выбранные услуги.');
        $selected=[];foreach($ids as $id){if(!is_string($id)||!isset($this->services[$id])||isset($selected[$id]))throw new \InvalidArgumentException('Проверьте выбранные услуги.');$selected[$id]=['id'=>$id]+$this->services[$id];}
        if (!$this->selection() && !$selected && !EstimateRepository::hasTask($details,$customer)) {
            throw new ValidationException(['object_details'=>'Выберите услугу или опишите задачу (не менее пяти букв).']);
        }
        $now=time();$history=array_values(array_filter($this->session->get('estimate_times',[]),static fn($time)=>is_int($time)&&$time>$now-600));
        if(count($history)>=5)throw new \InvalidArgumentException('Слишком много тестовых смет. Повторите через несколько минут.');
        $token=$this->repository->place($this->selection(),$customer,$details,array_values($selected),$key,$signature);
        $this->session->set('estimate_receipt',$token);$this->session->set('estimate_last',$key);$this->session->set('estimate_items',[]);$this->session->set('estimate_key',null);$history[]=$now;$this->session->set('estimate_times',$history);
    }
    public function receipt():?array{$token=$this->session->get('estimate_receipt');return is_string($token)?$this->repository->receipt($token):null;}
}
