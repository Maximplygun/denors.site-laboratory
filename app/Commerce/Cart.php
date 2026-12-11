<?php
declare(strict_types=1);
namespace Denors\Commerce;
use InvalidArgumentException;
final class Cart
{
    public const MAX_LINES=50;
    public const MAX_QUANTITY=99;
    public static function quantity(mixed $value):int
    {
        if(!is_string($value)||!preg_match('/\A[1-9][0-9]?\z/',$value))throw new InvalidArgumentException('Количество должно быть от 1 до 99.');
        return (int)$value;
    }
    public static function productId(mixed $value):int
    {
        if(!is_string($value)||!preg_match('/\A[1-9][0-9]{0,9}\z/',$value))throw new InvalidArgumentException('Некорректный товар.');
        return (int)$value;
    }
    public static function update(array $items,int $id,int $quantity,bool $add):array
    {
        $quantity=$add?($items[$id]??0)+$quantity:$quantity;
        if($quantity<1||$quantity>self::MAX_QUANTITY)throw new InvalidArgumentException('Не более 99 единиц одного товара.');
        if(!isset($items[$id])&&count($items)>=self::MAX_LINES)throw new InvalidArgumentException('Можно добавить не более 50 позиций.');
        $items[$id]=$quantity;return $items;
    }
    public static function customer(array $post):array
    {
        return Customer::fromArray($post);
    }

    public static function signature(array $items):string
    {
        return hash('sha256',json_encode($items,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
    }
    public static function totals(array $items):array
    {
        $known=0;$priced=0;$pending=false;
        foreach($items as $item){if($item['price_kopecks']===null)$pending=true;else{$known+=$item['price_kopecks']*$item['quantity'];++$priced;}}
        return ['known_total_kopecks'=>$priced?$known:null,'price_pending'=>$pending];
    }
    public static function money(?int $value):?string
    {
        return \Denors\Support\Money::format($value);
    }
}
