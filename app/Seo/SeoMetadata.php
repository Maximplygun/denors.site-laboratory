<?php
declare(strict_types=1);
namespace Denors\Seo;

final class SeoMetadata
{
    public static function resolve(array $data,string $canonical,string $title,?string $description):array
    {
        $path=parse_url($canonical,PHP_URL_PATH)?:'/';$query=parse_url($canonical,PHP_URL_QUERY)?:'';
        $published=isset($data['seoStore'])?$data['seoStore']->published($path):null;
        $fields=$published??['title'=>$title,'description'=>$description,'body_text'=>''];
        parse_str($query,$params);$page=$params['page']??'1';
        if($published!==null&&is_string($page)&&ctype_digit($page)&&(int)$page>1){$fields['title'].=' — Страница '.(int)$page;$fields['description'].=' Страница '.(int)$page.'.';}
        // Supplementary text is unique to page 1, never duplicated through pagination.
        if($query!=='')$fields['body_text']='';
        return $fields+['overridden'=>$published!==null];
    }
}
