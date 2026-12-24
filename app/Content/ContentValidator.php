<?php
declare(strict_types=1);
namespace Denors\Content;
use Denors\Commerce\ValidationException;

final class ContentValidator
{
    private static function text(array $data,string $key,int $limit,bool $required=false):string
    {
        $value=$data[$key]??'';if(is_string($value))$value=trim(str_replace(["\r\n","\r"],"\n",$value));
        if(!is_string($value)||!mb_check_encoding($value,'UTF-8')||mb_strlen($value)>$limit||preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$value)||($required&&$value===''))throw new ValidationException([$key=>'Проверьте значение и длину поля.']);return $value;
    }
    public static function fields(string $kind,array $post,bool $publish,bool $servicePage=false):array
    {
        if(!in_array($kind,ContentRegistry::KINDS,true))throw new ValidationException(['kind'=>'Неизвестный тип.']);
        if($kind==='layout'){$out=[];foreach(array_keys((require dirname(__DIR__,2).'/config/home-content.php')['layout']) as $key)$out[$key]=($post[$key]??null)==='1';return $out;}
        if($kind==='hero'){
            $out=[];foreach(['title'=>255,'accent'=>255,'lead'=>3000,'primary_label'=>80,'secondary_label'=>80] as $key=>$limit)$out[$key]=self::text($post,$key,$limit,$publish&&$key!=='accent');
            foreach(['primary_target','secondary_target'] as $key){$v=$post[$key]??'';if(!is_string($v)||!in_array($v,['visit','callback','contact','solutions','catalog','estimate','blog'],true))throw new ValidationException([$key=>'Выберите существующее действие.']);$out[$key]=$v;}return $out;
        }
        $out=['title'=>self::text($post,'title',500,$publish),'body_text'=>self::text($post,'body_text',60000)];
        try{$blocks=ContentBlocks::parse($out['body_text']);}catch(\InvalidArgumentException $e){throw new ValidationException(['body_text'=>$e->getMessage()]);}
        if($publish&&!$servicePage&&$kind!=='blog_category'&&$blocks===[])throw new ValidationException(['body_text'=>'Добавьте содержимое перед публикацией.']);
        if($publish&&$blocks!==[]&&!array_filter($blocks,static fn($b)=>$b['type']!=='heading'))throw new ValidationException(['body_text'=>'Добавьте текст или список, а не только заголовки.']);
        foreach($blocks as $block){if(isset($block['text'])&&mb_strlen($block['text'])>($block['type']==='heading'?500:20000))throw new ValidationException(['body_text'=>'Заголовок до 500 символов, абзац до 20 000.']);if(isset($block['items'])){if(count($block['items'])>100)throw new ValidationException(['body_text'=>'До 100 пунктов в одном списке.']);foreach($block['items'] as $item)if(mb_strlen($item)>20000)throw new ValidationException(['body_text'=>'Пункт списка до 20 000 символов.']);}}
        if(in_array($kind,['page','post'],true))$out['h1']=self::text($post,'h1',500,$publish);
        if($kind==='page'){
            $out['lead']=self::text($post,'lead',5000);
            if ($servicePage) {
                $out['lead']=self::text($post,'lead',500,$publish);
                $out['image']=self::text($post,'image',255);
                if ($out['image']!=='' && !preg_match('~\A/(?:assets|uploads)/(?:[\w-]+/)*[\w-]+\.(?:webp|avif|png|jpe?g)\z~i',$out['image'])) {
                    throw new ValidationException(['image'=>'Укажите локальный путь к изображению в /assets/ или /uploads/.']);
                }
                $out['show_menu']=($post['show_menu']??'')==='1';
                $position=self::text($post,'position',4,true);
                if (!ctype_digit($position)) throw new ValidationException(['position'=>'Укажите число от 0 до 9999.']);
                $out['position']=(int)$position;
            } elseif($publish)try{new InformationPage('/fixture/',$out['title'],$out['h1'],ContentBlocks::sections($blocks),lead:$out['lead']!==''?$out['lead']:null);}catch(\InvalidArgumentException){throw new ValidationException(['body_text'=>'До 30 разделов с непустым содержимым; заголовок до 500 символов.']);}
        }
        if(in_array($kind,ContentRegistry::CUSTOM,true)){
            $out['author']=self::text($post,'author',255,$publish&&$kind==='review');$out['source_note']=self::text($post,'source_note',2000);
            $out['confirmed']=($post['confirmed']??null)==='1';$position=$post['position']??'0';if(!is_string($position)||!preg_match('/\A(?:0|[1-9][0-9]{0,3})\z/',$position))throw new ValidationException(['position'=>'Порядок — число от 0 до 9999.']);$out['position']=(int)$position;
            if($publish&&(!$out['confirmed']||$out['source_note']===''))throw new ValidationException(['confirmed'=>'Подтвердите данные/права публикации и укажите внутренний источник.']);
        }
        return $out;
    }
}
