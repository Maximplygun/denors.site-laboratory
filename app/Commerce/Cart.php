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
        if(!isset($items[$id])&&count($items)>=self::MAX_LINES)throw new InvalidArgumentException('В корзине допускается не более 50 позиций.');
        $items[$id]=$quantity;return $items;
    }
    public static function customer(array $post):array
    {
        $value=static function(string $key,int $max)use($post):string{
            if(!is_string($post[$key]??''))throw new InvalidArgumentException('Проверьте контактные данные.');
            $v=trim($post[$key]??'');
            if(!mb_check_encoding($v,'UTF-8')||mb_strlen($v)>$max||preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$v))throw new InvalidArgumentException('Проверьте длину и формат контактных данных.');
            return $v;
        };
        $name=$value('name',120);$phone=$value('phone',40);$email=$value('email',254);$comment=$value('comment',2000);
        if(mb_strlen($name)<2||preg_match('/[<>\r\n]/',$name))throw new InvalidArgumentException('Укажите имя: от 2 до 120 символов.');
        if(!preg_match('/\A\+?[0-9 ()\p{Pd}\p{Zs}]+\z/u',$phone) || !preg_match('/\A[0-9]{10,15}\z/',preg_replace('/\D/','',$phone)))throw new InvalidArgumentException('Укажите телефон: от 10 до 15 цифр.');
        if($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('Проверьте адрес электронной почты.');
        if(($post['consent']??'')!=='1')throw new InvalidArgumentException('Для заявки требуется согласие на обработку контактных данных.');
        if(($post['website']??'')!=='')throw new InvalidArgumentException('Не удалось отправить форму.');
        return ['name'=>$name,'phone'=>$phone,'email'=>$email,'comment'=>$comment];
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
