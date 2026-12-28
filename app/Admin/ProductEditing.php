<?php
declare(strict_types=1);
namespace Denors\Admin;

use Denors\Catalog\{CatalogChanges,ProductHtml};
use Denors\Commerce\ValidationException;

trait ProductEditing
{
    public function attributes(): array
    {
        return (new CatalogChanges($this->pdo))->attributes();
    }

    private function attribute(array $post,int $actor): string
    {
        $all=$this->attributes();
        $id=$this->text($post,'attribute_id',32) ?: bin2hex(random_bytes(12));
        if (!empty($post['attribute_id']) && !isset($all[$id])) throw new ValidationException(['attribute'=>'Атрибут не найден.']);
        $name=$this->text($post,'name',100,true);
        $type=$this->text($post,'type',16,true);
        $position=$this->text($post,'position',5) ?: '0';
        if (!in_array($type,['text','number','boolean','select','multi'],true) || !ctype_digit($position) || is_numeric($name)) {
            throw new ValidationException(['attribute'=>'Проверьте название, тип и порядок.']);
        }
        $code=$this->text($post,'code',80) ?: ($all[$id]['code']??substr(self::slug($name),0,80) ?: $id);
        if (!preg_match('/^[a-z0-9][a-z0-9_-]*$/D',$code)) throw new ValidationException(['code'=>'Код — строчные латинские буквы, цифры, дефис или подчёркивание.']);
        $choices=array_values(array_unique(array_filter(array_map('trim',explode("\n",$this->text($post,'choices',5000))),static fn($v)=>$v!=='')));
        if (in_array($type,['select','multi'],true)&&!$choices) throw new ValidationException(['choices'=>'Перечислите варианты по одному на строку.']);
        $normalize=static fn($v)=>preg_replace('/[^\pL\d]+/u','',str_replace('видеокамер','камер',mb_strtolower($v)));
        foreach ($all as $key=>$a) {
            if ($key!==$id && (($a['code']??self::slug($a['name']))===$code || $normalize($a['name'])===$normalize($name))) {
                throw new ValidationException(['attribute'=>'Возможный дубль названия или кода — '.$a['name']]);
            }
        }
        $categories=$post['categories']??[];
        $known=array_column($this->categories(),'key');
        if (!is_array($categories)) throw new ValidationException(['categories'=>'Проверьте категории.']);
        foreach ($categories as $key) if (!in_array($key,$known,true)) throw new ValidationException(['categories'=>'Неизвестная категория.']);
        $deleted=isset($post['delete']);
        if (isset($all[$id])) {
            $tree=new \Denors\Catalog\CategoryTree($this->categories());
            foreach ($this->products() as $row) {
                if (!isset($row['editor']['attributes'][$id])) continue;
                $scope=[];
                foreach ($row['categories']??$this->product((int)$row['source_id'])['categories'] as $member) {
                    $scope=array_merge($scope,array_column($tree->ancestors($member),'key'));
                }
                $values=(array)$row['editor']['attributes'][$id];
                if (in_array($type,['select','multi'],true) && array_diff($values,$choices)) throw new ValidationException(['choices'=>'Нельзя убрать используемый вариант.']);
                if ($deleted || $type!==$all[$id]['type'] || ($categories && !array_intersect($categories,$scope))) {
                    throw new ValidationException(['attribute'=>'Сначала снимите привязку к товару '.$row['name']]);
                }
            }
        }
        $this->save('attribute',$id,compact('name','code','type','choices','categories','deleted')+[
            'visible'=>!isset($post['visibility_present'])||isset($post['visible']),
            'position'=>(int)$position,'unit'=>$this->text($post,'unit',30),'filter'=>isset($post['filter'])
        ],$this->version($post),$actor);
        return $id;
    }

    private static function number(string $value): int|float
    {
        $raw=str_replace(',','.',$value);
        if (strlen($raw)>15) throw new ValidationException(['spec'=>'Слишком длинное число.']);
        return str_contains($raw,'.')?(float)$raw:(int)$raw;
    }

    public function saveAttribute(array $post,int $actor): void
    {
        $this->write(fn()=>$this->attribute($post,$actor));
    }

    public static function slug(string $name): string
    {
        $map=array_combine(mb_str_split('абвгдеёжзийклмнопрстуфхцчшщъыьэюя'),
            explode(' ','a b v g d e e zh z i y k l m n o p r s t u f kh ts ch sh shch  y  e yu ya'));
        return trim(preg_replace('/[^a-z0-9]+/','-',strtr(mb_strtolower($name),$map)),'-');
    }

    private function uniqueCatalogPath(string $label,bool $suffix=true,string $prefix='/product/'): string
    {
        $slug=self::slug($label);
        if (!$slug || strlen($slug)>200) throw new ValidationException(['slug'=>'Укажите короткий адрес латиницей.']);
        $reserved=file_get_contents(dirname(__DIR__,2).'/docs/audit/legacy-urls.csv');
        $blocked=array_column($this->categories(),'original_path');
        foreach ($this->products() as $row) {
            foreach ($row['editor']['former_paths']??[] as $prior) $blocked[]=$prior;
        }
        $q=$this->pdo->prepare('SELECT 1 FROM denors_products WHERE path_hash=?');
        for ($n=1;;$n++) {
            $path=$prefix.$slug.($n>1?'-'.$n:'').'/';
            $q->execute([hash('sha256',$path)]);
            if (!$q->fetchColumn() && !in_array($path,$blocked,true) && !str_contains($reserved,'"'.$path.'"')) return $path;
            if (!$suffix) throw new ValidationException(['slug'=>'Адрес занят или зарезервирован.']);
        }
    }

    private function insertProduct(array $post,array $fields): int
    {
        $path=$this->uniqueCatalogPath($this->text($post,'slug',200) ?: $fields['name']);
        $id=(int)$this->pdo->query('SELECT GREATEST(COALESCE(MAX(source_id),0)+1,1000000000) FROM denors_products')->fetchColumn();
        $q=$this->pdo->prepare("INSERT INTO denors_products
            (source_id,sku,name,h1,seo_title,description_text,source_description_html,original_url,original_path,path_hash,stock_status,price_kopecks,source_payload,import_hash)
            VALUES (?,?,?,?,'',?,'',?,?,?,?,?,?,?)");
        $q->execute([$id,$fields['sku'],$fields['name'],$fields['h1'],$fields['description_text'],$path,$path,
            hash('sha256',$path),$fields['stock_status'],$fields['price_kopecks'],'{"origin":"admin"}',hash('sha256','admin:'.$id)]);
        return $id;
    }

    private function productExtras(int $id,array $post,array $fields,int $actor): array
    {
        $previous=$this->product($id);
        $editor=$previous['editor']??[];
        if (($post['editor_form']??'')!=='1') return $editor;
        if (($post['editor_complete']??'')!=='1') throw new ValidationException(['form'=>'Форма передана не полностью. Проверьте лимиты PHP.']);
        $replacement=$this->text($post,'replacement_slug',200);
        if ($replacement!=='') {
            $q=$this->pdo->prepare("SELECT 1 FROM denors_admin_users WHERE id=? AND active=1 AND role='administrator'");
            $q->execute([$actor]);
            if (!$q->fetchColumn() || $previous['source_payload']!=='{"origin":"admin"}' ||
                ($post['confirm_redirect']??'')!=='1' || !isset($post['publish'])) {
                throw new ValidationException(['slug'=>'Только администратор может подтвердить новый адрес собственного опубликованного товара.']);
            }
            $old=$previous['original_path'];
            if ($this->pdo->query("SHOW TABLES LIKE 'denors_seo_records'")->fetchColumn() &&
                (new \Denors\Seo\SeoStore($this->pdo))->record(hash('sha256',$old),true)) {
                throw new ValidationException(['slug'=>'Сначала согласуйте перенос отдельной SEO-записи.']);
            }
            $path=$this->uniqueCatalogPath($replacement,false);
            $this->pdo->prepare('UPDATE denors_products SET original_path=?,original_url=?,path_hash=? WHERE source_id=?')
                ->execute([$path,$path,hash('sha256',$path),$id]);
            $editor['former_paths'][]=$old;
        }
        $editor['published']=($post['publish']??'')==='1';
        $position=$this->text($post,'position',5);
        if ($position!==''&&!ctype_digit($position)) throw new ValidationException(['position'=>'Укажите число от 0 до 99999.']);
        if (!empty($editor['copy_review']) && $editor['published']) {
            if (($post['reviewed']??'')!=='1') throw new ValidationException(['reviewed'=>'Проверьте название, артикул и SEO копии перед публикацией.']);
            unset($editor['copy_review']);
        }
        if ($fields['sku']!=='' && $fields['sku']!==$previous['sku']) {
            foreach ($this->products() as $other) if ((int)$other['source_id']!==$id && mb_strtolower($fields['sku'])===mb_strtolower($other['sku'])) throw new ValidationException(['sku'=>'Артикул уже используется.']);
        }
        $editor['position']=(int)$position;
        $editor['primary']=$this->text($post,'primary',64);
        if ($editor['primary']!=='' && !in_array($editor['primary'],$fields['categories'],true)) throw new ValidationException(['primary'=>'Отметьте основную категорию в списке.']);
        try { $sale=\Denors\Import\ProductCsv::priceKopecks($this->text($post,'sale_price',32)); }
        catch (\RuntimeException) { throw new ValidationException(['sale_price'=>'Проверьте цену.']); }
        if ($sale && $sale>=$fields['price_kopecks']) throw new ValidationException(['sale_price'=>'Акционная цена должна быть ниже базовой.']);
        $editor['sale']=$sale;
        if ($sale) $editor['regular_price']=$fields['price_kopecks'];
        else unset($editor['regular_price']);
        foreach (['mpn','gtin','manual_title','manual_description','og_title','og_description','twitter_title','twitter_description','og_image','twitter_image','robots'] as $key) {
            $editor[$key]=$this->text($post,$key,1000);
        }
        if ($editor['gtin']!=='' && !preg_match('/^(?:\d{8}|\d{12,14})$/D',$editor['gtin'])) throw new ValidationException(['gtin'=>'GTIN содержит 8, 12, 13 или 14 цифр.']);
        if (!in_array($editor['robots'],['','noindex'],true)) throw new ValidationException(['robots'=>'Проверьте режим индексации.']);
        if ($editor['gtin']!=='') {
            $sum=0;
            foreach (str_split(strrev($editor['gtin'])) as $n=>$digit) $sum+=(int)$digit*($n%2?3:1);
            if ($sum%10!==0) throw new ValidationException(['gtin'=>'Неверная контрольная цифра GTIN.']);
        }
        $html=ProductHtml::clean($this->text($post,'rich_html',180000));
        $original='<p>'.nl2br(htmlspecialchars($previous['description_text'],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'),false).'</p>';
        if (!empty($editor['html']) || $html!==ProductHtml::clean($original)) $editor['html']=$html;
        $editor['attributes']=[];
        $defs=$this->attributes();
        $tree=new \Denors\Catalog\CategoryTree($this->categories());
        $scope=[];
        foreach ($fields['categories'] as $member) $scope=array_merge($scope,array_column($tree->ancestors($member),'key'));
        if (!is_array($post['spec']??[])) throw new ValidationException(['spec'=>'Проверьте список.']);
        foreach ($post['spec']??[] as $pair) {
            if (!is_array($pair)) throw new ValidationException(['spec'=>'Проверьте строку.']);
            $key=$this->text($pair,'key',32);
            $multi=($defs[$key]['type']??'')==='multi';
            $value=$multi?($pair['value']??[]):$this->text($pair,'value',1000);
            if ($value===''||$value===[]) continue;
            if ($multi && (!is_array($value)||!array_is_list($value)||array_filter($value,static fn($v)=>!is_string($v)))) {
                throw new ValidationException(['spec'=>'Выберите предложенные варианты.']);
            }
            if (!$key && ($name=$this->text($pair,'name',100))) {
                foreach ($defs as $k=>$def) if (mb_strtolower($def['name'])===mb_strtolower($name)) $key=$k;
                if (!$key) {
                    $key=$this->attribute(['name'=>$name,'type'=>'text','version'=>'0'],$actor);
                    $defs=$this->attributes();
                }
            }
            $a=$defs[$key]??null;
            if (!$a || isset($editor['attributes'][$key]) || ($a['categories']&&!array_intersect($a['categories'],$scope))
                || (in_array($a['type'],['select','multi'],true)&&array_diff((array)$value,$a['choices']))
                || ($a['type']==='number'&&!preg_match('/^-?\d+(?:[.,]\d+)?$/D',$value))
                || ($a['type']==='boolean'&&!in_array(mb_strtolower($value),['да','нет'],true))) {
                throw new ValidationException(['spec'=>'Проверьте тип значения, привязку к категории и дубли атрибутов.']);
            }
            if ($a['type']==='multi' && !is_array($value)) throw new ValidationException(['spec'=>'Выберите атрибут из библиотеки.']);
            $editor['attributes'][$key]=match($a['type']) {
                'multi'=>array_values(array_unique($value)),
                'boolean'=>mb_strtolower($value)==='да',
                'number'=>self::number($value),
                default=>$value,
            };
        }
        $ids=array_map('intval',array_column((new \Denors\Import\ProductRepository($this->pdo))->paths(),'source_id'));
        foreach (['related','compatible','accessories'] as $key) {
            $editor[$key]=[];
            foreach (preg_split('/[\s,]+/',$this->text($post,$key,500),-1,PREG_SPLIT_NO_EMPTY) as $other) {
                if (!ctype_digit($other) || (int)$other===$id || in_array((int)$other,$editor[$key],true)
                    || (!in_array((int)$other,$ids,true) && !in_array((int)$other,$previous['editor'][$key]??[],true))) throw new ValidationException([$key=>'Выберите доступные товары без повторов.']);
                $editor[$key][]=(int)$other;
            }
        }
        $old=$this->gallery($id);
        $images=[];
        if (count($old)!==count((array)($post['gallery']??[]))) throw new ValidationException(['gallery'=>'Состав галереи изменился. Обновите страницу.']);
        if (!is_array($post['gallery']??[])) throw new ValidationException(['gallery'=>'Проверьте изображения.']);
        foreach ($post['gallery']??[] as $index=>$image) {
            if (!isset($old[$index]) || !is_array($image) || isset($image['remove'])) continue;
            $images[]=['path'=>$old[$index]['path'],'alt'=>$this->text($image,'alt',500),
                'order'=>($post['main_image']??'')===(string)$index?-1:abs((int)$this->text($image,'order',5))];
        }
        foreach (['og_image','twitter_image'] as $key) {
            if ($editor[$key]!=='' && !in_array($editor[$key],array_column($images,'path'),true)) throw new ValidationException([$key=>'Выберите изображение из галереи.']);
        }
        foreach ($_FILES['photos']['tmp_name']??[] as $n=>$tmp) {
            if ($_FILES['photos']['error'][$n]===UPLOAD_ERR_NO_FILE) continue;
            $images[]=['path'=>self::upload($tmp),'alt'=>$fields['name'],'order'=>count($images)];
        }
        usort($images,static fn($a,$b)=>$a['order']<=>$b['order']);
        if (isset($editor['gallery']) || $images!==$old) $editor['gallery']=$images;
        return $editor;
    }

    public function gallery(int $id):array
    {
        if (!$id) return [];
        $p=(new \Denors\Import\ProductRepository($this->pdo))->get($id);
        return $p->editor['gallery']??array_map(static fn($path,$n)=>['path'=>$path,'alt'=>$p->editor['alts'][$n]??'','order'=>$n],$p->images,array_keys($p->images));
    }

    private static function upload(string $file): string
    {
        $bad=new ValidationException(['gallery'=>'Нужен JPEG, PNG или WebP до 5 МБ и 12 Мп.']);
        if (!is_uploaded_file($file) || filesize($file)>5242880 || !function_exists('imagewebp')) throw $bad;
        $info=@getimagesize($file);
        if (!$info || $info[0]*$info[1]>12000000 || !in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true)) throw $bad;
        $im=@imagecreatefromstring(file_get_contents($file));
        if (!$im) throw $bad;
        $dir=dirname(__DIR__,2).'/public/uploads/products';
        if (!is_dir($dir) && !mkdir($dir,0755,true)) throw $bad;
        $name=bin2hex(random_bytes(16)).'.webp';
        imagesavealpha($im,true);
        if (!imagewebp($im,$dir.'/'.$name,86)) throw $bad;
        return '/uploads/products/'.$name;
    }
}
