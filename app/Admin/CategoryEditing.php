<?php
declare(strict_types=1);
namespace Denors\Admin;

use Denors\Catalog\{CatalogChanges,ProductHtml};
use Denors\Commerce\ValidationException;
use PDO;

trait CategoryEditing
{
    public function categoryOverrides(string $key): array
    {
        return $key===''?[]:(new CatalogChanges($this->pdo))->apply('category',$key,[]);
    }

    public function saveCategory(string $key,array $post,int $actor): string
    {
        $version=$this->version($post);
        $fields=['name'=>$this->text($post,'name',255,true),'parent_key'=>$this->text($post,'parent_key',64) ?: null];
        $extended=isset($post['category_form']);
        if ($key==='' && !$extended) throw new ValidationException(['form'=>'Откройте форму новой категории.']);
        if ($extended && (!isset($post['category_complete']) || !array_key_exists('rich_html',$post))) throw new ValidationException(['form'=>'Форма получена не полностью.']);
        $this->write(function() use (&$key,$fields,$post,$version,$actor,$extended) {
            if ($key==='') {
                $path=$this->uniqueCatalogPath($fields['name'],true,'/product-category/');
                $key=hash('sha256','admin-category:'.$path);
                $this->pdo->prepare('INSERT INTO denors_categories (category_key,name,chain_json,original_path) VALUES (?,?,?,?)')
                    ->execute([$key,$fields['name'],json_encode([$fields['name']],JSON_THROW_ON_ERROR),$path]);
            }
            $q=$this->pdo->prepare('SELECT name,parent_key,description_text FROM denors_categories WHERE category_key=? FOR UPDATE');
            $q->execute([$key]);
            $base=$q->fetch(PDO::FETCH_ASSOC);
            if (!$base) throw new ValidationException(['id'=>'Категория не найдена.']);
            $base['description_text']??='';
            $changes=new CatalogChanges($this->pdo);
            $previous=$changes->apply('category',$key,[],true);
            $map=array_column($this->categories(),'parent_key','key');
            $parent=$fields['parent_key'];
            $seen=[$key=>true];
            while ($parent!==null) {
                if (!array_key_exists($parent,$map)) throw new ValidationException(['parent_key'=>'Родитель не найден.']);
                if (isset($seen[$parent])) throw new ValidationException(['parent_key'=>'Категория не может быть своим потомком.']);
                $seen[$parent]=true;
                $parent=$map[$parent];
            }
            if ($extended) {
                $fields+=$this->categoryOptions($post,$previous,$this->category($key));
            } else {
                $fields['description_text']=$this->text($post,'description_text',60000);
                $fields+=$previous;
            }
            foreach ($base as $field=>$original) {
                if (array_key_exists($field,$fields) && $fields[$field]===$original) unset($fields[$field]);
            }
            $this->save('category',$key,$fields,$version,$actor);
        });
        return $key;
    }

    private function categoryOptions(array $post,array $previous,array $base): array
    {
        $fields=['published'=>($post['publish']??'')==='1'];
        foreach (['h1','intro','body_heading','alt','body_alt','seo_title','seo_description',
                  'og_title','og_description','twitter_title','twitter_description','robots'] as $field) {
            $value=$this->text($post,$field,$field==='intro'?420:1000);
            if ($value!=='') $fields[$field]=$value;
        }
        if (!in_array($fields['robots']??'',['','noindex'],true)) throw new ValidationException(['robots'=>'Проверьте индексацию.']);
        $position=$this->text($post,'position',6);
        if ($position!=='') {
            if (!ctype_digit($position)) throw new ValidationException(['position'=>'Укажите целое число от 0 до 999999.']);
            $fields['position']=(int)$position;
        }
        $html=ProductHtml::clean($this->text($post,'rich_html',180000));
        if ($html===ProductHtml::clean($base['rendered_html'])) {
            $fields+=array_intersect_key($previous,array_flip(['body_html','description_text']));
        } else {
            $fields['body_html']=$html;
            $fields['description_text']=$html!==''?\Denors\Import\ProductCsv::plainText($html):'';
        }
        foreach (['image_path','hero_image','body_image','og_image','twitter_image'] as $field) {
            if (!isset($post['reset_'.$field]) && isset($previous[$field])) $fields[$field]=$previous[$field];
            $file=$_FILES[$field]??null;
            if (!$file || $file['error']===UPLOAD_ERR_NO_FILE) continue;
            if ($file['error']!==UPLOAD_ERR_OK || !is_string($file['tmp_name'])) throw new ValidationException([$field=>'Ошибка загрузки изображения.']);
            $fields[$field]=self::upload($file['tmp_name']);
        }
        return $fields;
    }
}
