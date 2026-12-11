<?php
declare(strict_types=1);
namespace Denors\Commerce;

final class Customer
{
    public static function fromArray(array $post): array
    {
        $errors=[]; $values=[];
        foreach (['name'=>120,'phone'=>40,'email'=>254,'comment'=>2000] as $key=>$limit) {
            $raw=$post[$key]??'';
            if (!is_string($raw) || !mb_check_encoding($raw,'UTF-8') || mb_strlen($raw)>$limit || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$raw)) {
                $errors[$key]='Проверьте длину и формат поля.'; $values[$key]='';
            } else $values[$key]=trim($raw);
        }
        if (!isset($errors['name']) && (mb_strlen($values['name'])<2 || preg_match('/[<>\r\n]/',$values['name']))) $errors['name']='Укажите имя: от 2 до 120 символов.';
        if (!isset($errors['phone']) && (!preg_match('/\A\+?[0-9 ()\p{Pd}\p{Zs}]+\z/u',$values['phone']) || !preg_match('/\A[0-9]{10,15}\z/',preg_replace('/\D/','',$values['phone'])))) $errors['phone']='Укажите телефон: от 10 до 15 цифр.';
        if (!isset($errors['email']) && $values['email']!=='' && !filter_var($values['email'],FILTER_VALIDATE_EMAIL)) $errors['email']='Проверьте адрес электронной почты.';
        if (($post['consent']??'')!=='1') $errors['consent']='Подтвердите согласие на обработку контактных данных.';
        if (($post['website']??'')!=='') throw new \InvalidArgumentException('Не удалось отправить форму.');
        if ($errors) throw new ValidationException($errors);
        return $values;
    }
}
