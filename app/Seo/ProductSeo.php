<?php
declare(strict_types=1);
namespace Denors\Seo;



final class ProductSeo
{
    public static function defaults(\Denors\Catalog\ProductDetails $p,array $category): array
    {
        $editor=$p->editor;
        $features=[];
        foreach(array_slice($p->specifications,0,3,true) as $key=>$value) $features[]=$key.' — '.$value;
        $tokens=['{name}'=>$p->title,'{category}'=>$category['name']??'','{brand}'=>$p->manufacturer??'',
            '{sku}'=>$p->sku??'','{features}'=>implode(', ',$features)];
        $templates=(require dirname(__DIR__,2).'/config/product-seo.php')[$category['original_path']??'']??[];
        $title=(!empty($editor['title_fallback'])?'':trim($p->seoTitle??'')) ?: (strtr($templates['title']??'',$tokens) ?: $p->title.' — Денорс');
        $summary=$features ? implode(', ',$features) : ($category['name']??'Оборудование систем безопасности');
        $description=trim($p->seoDescription??'') ?: (strtr($templates['description']??'',$tokens) ?:
            $p->title.'. '.$summary.'. '.($p->formattedPrice()?'Цена '.$p->formattedPrice().'. ':'Уточните цену у менеджера. ').'Подбор оборудования и консультация в Денорс.');
        return compact('title','description');
    }

    public static function build(array $data, array $crumbs): array
    {
        $p=$data['product'];
        $editor=$p->editor;
        $url=$data['canonical']??'';
        $origin=substr($url,0,strlen($url)-strlen((string)parse_url($url,PHP_URL_PATH)));
        $category=$data['category']??[];
        ['title'=>$title,'description'=>$description]=self::defaults($p,$category);
        $seo=SeoMetadata::resolve($data,$url,$title,$description);
        if (!$seo['overridden']) {
            $seo['title']=($editor['manual_title']??'') ?: $title;
            $seo['description']=($editor['manual_description']??'') ?: $description;
        }
        $images=array_map(static fn($path)=>$origin.$path,$p->images);
        $node=['@type'=>'Product','@id'=>$url.'#product','name'=>$p->title,'url'=>$url,'description'=>$seo['description']];
        if ($images) $node['image']=$images;
        if ($p->manufacturer) $node['brand']=['@type'=>'Brand','name'=>$p->manufacturer];
        if (trim($p->sku??'')!=='') $node['sku']=$p->sku;
        foreach(['mpn','gtin'] as $key) if (!empty($editor[$key])) $node[$key]=$editor[$key];
        foreach ($p->specifications as $key=>$value) {
            if (in_array(mb_strtolower(trim($key)),['sku','артикул','mpn','gtin','бренд','производитель'],true)
                && in_array($value,[$p->sku,$p->manufacturer,$editor['mpn']??null,$editor['gtin']??null],true)) continue;
            $node['additionalProperty'][]=['@type'=>'PropertyValue','name'=>$key,'value'=>$value];
        }
        $status=['instock'=>'InStock','onbackorder'=>'BackOrder','outofstock'=>'OutOfStock'];
        if ($p->priceKopecks>0 && isset($status[$p->stockStatus])) {
            $node['offers']=['@type'=>'Offer','price'=>number_format($p->priceKopecks/100,2,'.',''),
                'priceCurrency'=>'RUB','url'=>$url,'availability'=>'https://schema.org/'.$status[$p->stockStatus]];
        }
        $trail=[];
        foreach ($crumbs as $path=>$name) $trail[]=['@type'=>'ListItem','position'=>count($trail)+1,'name'=>$name,'item'=>$origin.$path];
        $schema=['@context'=>'https://schema.org','@graph'=>[$node,['@type'=>'BreadcrumbList','itemListElement'=>$trail]]];
        $social=[];
        foreach(['og','twitter'] as $prefix) {
            foreach(['title','description'] as $key) $social[$prefix.':'.$key]=($editor[$prefix.'_'.$key]??'') ?: $seo[$key];
            $image=($editor[$prefix.'_image']??'') ?: ($p->images[0]??'');
            if ($image) $social[$prefix.':image']=$origin.$image;
        }
        $social+=['og:type'=>'product','og:url'=>$url,'og:site_name'=>'Денорс','og:locale'=>'ru_RU','twitter:card'=>isset($social['twitter:image'])?'summary_large_image':'summary'];
        return $seo+compact('schema','social');
    }
}
