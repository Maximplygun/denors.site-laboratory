<?php
declare(strict_types=1);
namespace Denors\Commerce;
use PDO;
use InvalidArgumentException;
final readonly class OrderRepository
{
    public function __construct(private PDO $pdo){}
    public function items(array $cart,bool $lock=false):array
    {
        return (new ProductSelection($this->pdo))->items($cart,$lock);
    }

    public function place(array $cart,array $customer,string $submissionKey,string $expectedSignature):string
    {
        $this->pdo->beginTransaction();
        try{
            $q=$this->pdo->prepare('SELECT public_token FROM denors_orders WHERE submission_key=?');$q->execute([$submissionKey]);$existing=$q->fetchColumn();
            if(is_string($existing)){$this->pdo->commit();return $existing;}
            if($cart===[]||count($cart)>Cart::MAX_LINES)throw new InvalidArgumentException('Корзина пуста или превышен лимит позиций.');
            $items=$this->items($cart,true);
            foreach($items as $item)if($item['price_kopecks']<=0||in_array($item['stock_status'],['missing','outofstock'],true))throw new InvalidArgumentException('Некоторые товары недоступны. Проверьте корзину.');
            if(!hash_equals($expectedSignature,Cart::signature($items)))throw new InvalidArgumentException('Цена или наличие изменились. Откройте оформление заново и проверьте корзину.');
            $totals=Cart::totals($items);$token=bin2hex(random_bytes(32));
            $q=$this->pdo->prepare('INSERT INTO denors_orders (public_token,submission_key,customer_name,phone,email,comment,items_json,known_total_kopecks,price_pending,status,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP())');
            $q->execute([$token,$submissionKey,$customer['name'],$customer['phone'],$customer['email']!==''?$customer['email']:null,$customer['comment'],json_encode($items,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$totals['known_total_kopecks'],(int)$totals['price_pending'],'test_new']);
            $this->pdo->commit();return $token;
        }catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();
            if($e instanceof \PDOException && $e->getCode()==='23000'){$q=$this->pdo->prepare('SELECT public_token FROM denors_orders WHERE submission_key=?');$q->execute([$submissionKey]);$token=$q->fetchColumn();if(is_string($token))return $token;}
            throw $e;
        }
    }
    public function receipt(string $token):?array
    {
        $q=$this->pdo->prepare('SELECT id,items_json,known_total_kopecks,price_pending,status FROM denors_orders WHERE public_token=?');$q->execute([$token]);$r=$q->fetch(PDO::FETCH_ASSOC);
        if(!$r)return null;$r['items']=json_decode($r['items_json'],true,flags:JSON_THROW_ON_ERROR);$r['known_total_kopecks']=$r['known_total_kopecks']===null?null:(int)$r['known_total_kopecks'];return $r;
    }
}
