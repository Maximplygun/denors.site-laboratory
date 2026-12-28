<?php
declare(strict_types=1);
namespace Denors\Commerce;
use InvalidArgumentException;
final readonly class CartFlow
{
    public function __construct(private SessionStore $session,private OrderRepository $orders){}
    public function token():string
    {
        $token=$this->session->get('csrf');if(!is_string($token)){$token=bin2hex(random_bytes(32));$this->session->set('csrf',$token);}return $token;
    }
    public function validToken(mixed $token):bool{return is_string($token)&&hash_equals($this->token(),$token);}
    public function cart():array{$cart=$this->session->get('cart',[]);return is_array($cart)?$cart:[];}
    public function summary():array
    {
        $items=$this->orders->items($this->cart());$blocked=false;
        foreach($items as $item)if($item['price_kopecks']<=0||in_array($item['stock_status'],['missing','outofstock'],true))$blocked=true;
        return ['items'=>$items,'blocked'=>$blocked,'csrf'=>$this->token()]+Cart::totals($items);
    }
    public function change(array $post):void
    {
        $id=Cart::productId($post['product_id']??null);$action=$post['action']??'';$cart=$this->cart();
        if($action==='remove'){unset($cart[$id]);}
        elseif(in_array($action,['add','update'],true)){
            $quantity=Cart::quantity($post['quantity']??null);
            $item=$this->orders->items([$id=>$quantity])[0];
            if($item['price_kopecks']<=0||in_array($item['stock_status'],['missing','outofstock'],true))throw new InvalidArgumentException('Товар сейчас недоступен. Свяжитесь с компанией для уточнения.');
            $cart=Cart::update($cart,$id,$quantity,$action==='add');
        }else throw new InvalidArgumentException('Некорректное действие с корзиной.');
        $this->session->set('cart',$cart);$this->session->set('checkout_key',null);$this->session->set('checkout_snapshot',null);
    }
    public function checkout():array
    {
        $summary=$this->summary();$signature=Cart::signature($summary['items']);$key=$this->session->get('checkout_key');
        if(!is_string($key)||$signature!==$this->session->get('checkout_snapshot')){$key=bin2hex(random_bytes(32));$this->session->set('checkout_key',$key);$this->session->set('checkout_snapshot',$signature);}
        return $summary+['submission_key'=>$key,'snapshot'=>$signature];
    }
    public function submit(array $post):void
    {
        $key=$post['submission_key']??null;
        if(!is_string($key)||!preg_match('/\A[a-f0-9]{64}\z/',$key)||!is_string($post['snapshot']??null)||!preg_match('/\A[a-f0-9]{64}\z/',$post['snapshot']))throw new InvalidArgumentException('Форма устарела. Откройте оформление заново.');
        if(is_string($key)&&hash_equals((string)$this->session->get('last_submission',''),$key)&&$this->session->get('receipt'))return;
        if(!is_string($key)||!is_string($post['snapshot']??null)||!hash_equals((string)$this->session->get('checkout_key',''),$key)||!hash_equals((string)$this->session->get('checkout_snapshot',''),$post['snapshot']))throw new InvalidArgumentException('Форма устарела. Откройте оформление заново.');
        $customer=Cart::customer($post);$now=time();$history=array_values(array_filter($this->session->get('order_times',[]),static fn($time)=>is_int($time)&&$time>$now-600));
        if(count($history)>=5)throw new InvalidArgumentException('Слишком много тестовых заявок. Повторите через несколько минут.');
        $token=$this->orders->place($this->cart(),$customer,$key,$post['snapshot']);
        $this->session->set('receipt',$token);$this->session->set('last_submission',$key);$this->session->set('cart',[]);$this->session->set('checkout_key',null);$this->session->set('checkout_snapshot',null);$history[]=$now;$this->session->set('order_times',$history);
    }
    public function receipt():?array
    {
        $token=$this->session->get('receipt');return is_string($token)?$this->orders->receipt($token):null;
    }
}
