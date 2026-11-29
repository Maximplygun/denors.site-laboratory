<?php
declare(strict_types=1);
namespace Denors\Controllers;
use Denors\Import\ProductRepository;
use Denors\Support\View;
use Denors\Catalog\{SearchQuery,ProductSearch};
use Denors\Http\Response;
final readonly class CatalogController
{
    public function __construct(private View $view,private ProductRepository $products){}
    public function __invoke(string $requestUri, ?string $categoryKey=null): Response
    {
        parse_str(explode('?',$requestUri,2)[1]??'',$parameters);
        if($categoryKey!==null)unset($parameters['category']);
        $data=['heading'=>'Каталог оборудования','action'=>'/shop/','categoryAction'=>'/shop/','categories'=>$this->products->categories(),'values'=>$parameters];
        $keys=[];$status=200;
        try{
            $query=SearchQuery::fromArray($parameters);
            $selected=$categoryKey??($parameters['category']??'');
            if(!is_string($selected))throw new \InvalidArgumentException('Некорректный раздел каталога.');
            if($selected!==''){
                if(!in_array($selected,array_column($data['categories'],'key'),true))throw new \InvalidArgumentException('Раздел каталога не найден.');
                $keys=[$selected];
                do{$before=count($keys);foreach($data['categories'] as $node)if(in_array($node['parent_key'],$keys,true)&&!in_array($node['key'],$keys,true))$keys[]=$node['key'];}while(count($keys)>$before);
                $data['extraParameters']=['category'=>$selected];
                $data['subcategories']=array_values(array_filter($data['categories'],static fn($node)=>$node['parent_key']===$selected));
                foreach($data['categories'] as $node)if($node['key']===$selected){
                    if(!empty($node['original_path'])){
                        if($categoryKey===null){
                            $redirect=array_intersect_key($parameters,array_flip(['q','min','max','sort','page']));
                            $suffix=$redirect===[]?'':'?'.http_build_query($redirect,'','&',PHP_QUERY_RFC3986);
                            return new Response('',301,['Location'=>$node['original_path'].$suffix]);
                        }
                        $data['action']=$node['original_path'];unset($data['extraParameters']);
                        $data['canonical']='https://denors.ru'.$node['original_path'];
                    }
                    $data['heading']=$node['name'];
                    $data['seoTitle']=$node['seo_title']??($node['name'].' — Денорс');
                    $data['seoDescription']=$node['seo_description']??null;
                    $data['categoryImage']=$node['image_path']??null;
                    $data['categoryDescription']=$node['description_text']??null;
                    break;
                }
            }
        }catch(\InvalidArgumentException $e){$query=SearchQuery::fromArray([]);$data['error']=$e->getMessage();$status=400;}
        $items=$this->products->items($keys);
        $data['hidePriceFilters']=!array_filter($items,static fn($item)=>$item->product->priceKopecks!==null);
        if($data['hidePriceFilters'] && ($query->minimum!==null || $query->maximum!==null || in_array($query->sort,['price_asc','price_desc'],true))){$data['error']='Фильтрация и сортировка по цене пока недоступны.';$status=400;}
        $data['query']=$query;$data['result']=(new ProductSearch())->search($items,$query);
        if(isset($data['seoTitle']) && $data['result']['page']>1)$data['seoTitle'].=' — Страница '.$data['result']['page'];
        if(isset($data['canonical']) && $data['result']['page']>1)$data['canonical'].='?page='.$data['result']['page'];
        return new Response($this->view->render('pages/search',$data),$status);
    }
}
