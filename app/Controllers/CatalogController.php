<?php
declare(strict_types=1);
namespace Denors\Controllers;
use Denors\Import\ProductRepository;
use Denors\Support\View;
use Denors\Catalog\{SearchQuery,ProductSearch};
use Denors\Http\Response;
final readonly class CatalogController
{
    public function __construct(private View $view,private ProductRepository $products,private \Denors\Support\SiteUrl $siteUrl,private ?\Denors\Commerce\CartFlow $commerce=null,private ?\Denors\Estimate\EstimateFlow $estimates=null,private ?array $navigationCategories=null,private ?array $metrics=null,private string $environment='staging'){}
    public function suggest(string $uri): Response
    {
        $headers = ['Content-Type'=>'application/json; charset=UTF-8','X-Robots-Tag'=>'noindex, nofollow, noarchive'];
        parse_str(explode('?', $uri, 2)[1] ?? '', $params);
        try {
            $query = SearchQuery::fromArray(['q'=>$params['q'] ?? '']);
            if (mb_strlen($query->text) < 2) return new Response('[]', 200, $headers);
        } catch (\InvalidArgumentException) {
            return new Response('[]', 400, $headers);
        }
        try {
            if (!$this->allowSuggestions()) return new Response('[]', 429, $headers + ['Retry-After'=>'10']);
            $items = $this->products->items([], $query->text);
            $matches = (new ProductSearch())->search($items, $query, true);
            $result = [];
            foreach (array_slice($matches['items'], 0, 7) as $item) {
                $p = $item->product;
                $result[] = ['url'=>$item->originalPath,'name'=>$p->title,'sku'=>$p->sku,
                    'image'=>$p->images[0] ?? null,'price'=>$p->formattedPrice(),'stock'=>$p->stockStatus];
            }
            return new Response(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 200, $headers);
        } catch (\Throwable $error) {
            error_log('Catalog suggestions unavailable: '.get_class($error));
            return new Response('[]', 503, $headers);
        }
    }

    private function allowSuggestions(): bool
    {
        // Bounded buckets outside public/, shared across workers. Never store raw IPs or queries.
        $bucket = substr(hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'local'), 0, 3);
        $dir = dirname(__DIR__,2).'/storage/cache';
        if (!is_dir($dir) && !mkdir($dir,0700,true) && !is_dir($dir)) return false;
        $file = fopen($dir.'/suggest-'.$bucket, 'c+');
        if (!$file) return false;
        try {
            if (!flock($file, LOCK_EX)) return false;
            $window = intdiv(time(), 10);
            [$previous, $count] = array_pad(explode(':', stream_get_contents($file)), 2, 0);
            $next = (int)$previous === $window ? (int)$count + 1 : 1;
            if ($next > 40) return false;
            rewind($file);
            ftruncate($file, 0);
            return fwrite($file, "$window:$next") !== false;
        } finally {
            fclose($file);
        }
    }

    public function __invoke(string $requestUri, ?string $categoryKey=null): Response
    {
        parse_str(explode('?',$requestUri,2)[1]??'',$parameters);
        $hasAlias=isset($parameters['category']);
        if($categoryKey!==null)unset($parameters['category']);
        $data=['heading'=>'Каталог оборудования','action'=>'/shop/','categoryAction'=>'/shop/','categories'=>$this->navigationCategories ?? $this->products->categories(),'values'=>$parameters,'canonical'=>$this->siteUrl->absolute('/shop/')];
        $tree=new \Denors\Catalog\CategoryTree($data['categories']);
        $data['categoryMetrics']=$this->metrics ?? $this->products->categoryOverview($data['categories']);
        $data['categoryTree']=$tree->visible($data['categoryMetrics'],$categoryKey!==null);
        $data['fullTree']=$tree;
        $data['catalogLanding']=!array_filter($parameters,static fn($v,$key)=>str_starts_with((string)$key,'attr_') && $v!=='',ARRAY_FILTER_USE_BOTH) && $categoryKey===null&&!array_filter(array_intersect_key($parameters,array_flip(['q','min','max','sort','page','category','stock'])),static fn($v)=>$v!=='');
        $data['siteUrl']=$this->siteUrl;$data['selectedCategory']=null;
        $keys=[];$status=200;
        try{
            $query=SearchQuery::fromArray($parameters);
            $selected=$categoryKey??($parameters['category']??'');
            if(!is_string($selected))throw new \InvalidArgumentException('Некорректный раздел каталога.');
            if($selected!==''){
                if(!in_array($selected,array_column($data['categories'],'key'),true))throw new \InvalidArgumentException('Раздел каталога не найден.');
                $keys=$tree->descendants($selected);
                $data['extraParameters']=['category'=>$selected];
                $data['subcategories']=$data['categoryTree']->children($selected);
                foreach($data['categories'] as $node)if($node['key']===$selected){
                    if(!empty($node['original_path'])){
                        if($categoryKey===null){
                            return new Response('Страница не найдена.',404);
                        }
                        $data['action']=$node['original_path'];unset($data['extraParameters']);
                        $data['canonical']=$this->siteUrl->absolute($node['original_path']);
                    }
                    $data['selectedCategory']=$node;
                    $data['heading']=($node['h1']??'') ?: $node['name'];
                    $data['seoTitle']=($node['seo_title']??'') ?: ($node['name'].' — Денорс');
                    $data['seoDescription']=($node['seo_description']??'') ?: ($node['name'].'. '.(($node['intro']??'') ?: 'Подберите оборудование для системы безопасности и уточните стоимость монтажа у специалистов Денорс.'));
                    $data['categoryImage']=$node['hero_image']??$node['image_path']??null;
                    if ($query->page===1 && $query->text==='' && $query->minimum===null && $query->maximum===null && $query->sort==='default') {
                        $data['categoryHtml']=$this->products->categoryHtml($node);
                    }
                    break;
                }
            }
        }catch(\InvalidArgumentException $e){$query=SearchQuery::fromArray([]);$data['error']=$e->getMessage();$status=400;}
        if($data['catalogLanding']){
            $data['seoTitle']=\Denors\Seo\SeoMetadata::SHOP_TITLE;
            $data['seoDescription']=\Denors\Seo\SeoMetadata::SHOP_DESCRIPTION;
            $data['query']=$query;$data['result']=['items'=>[],'total'=>0,'page'=>1,'pages'=>1];
            return new Response($this->view->render('pages/search',$data),$status);
        }
        $data['csrf']=$this->commerce?->token();$data['estimateCsrf']=$this->estimates?->token();
        $items=$this->products->items($keys);
        $data['hidePriceFilters']=!array_filter($items,static fn($item)=>$item->product->priceKopecks!==null);
        $stock=$parameters['stock']??'';
        if (!in_array($stock,['','instock','onbackorder','outofstock'],true)) return new Response('Некорректное наличие.',400);
        if ($stock!=='') {
            $data['stock']=$data['extraParameters']['stock']=$stock;
            $items=array_values(array_filter($items,static fn($item)=>$item->product->stockStatus===$stock));
        }
        foreach ($this->products->filterAttributes() as $id=>$attr) {
            $name=$attr['name'];
            $options=[];
            foreach ($items as $item) {
                foreach ($item->product->editor['filterValues'][$id]??[] as $value) $options[$value]=$value;
            }
            if (!$options) continue;
            $param='attr_'.$id;
            $choice=$parameters[$param]??'';
            if (!is_string($choice)) return new Response('Некорректный фильтр.',400);
            $data['attributeFilters'][$param]=compact('name','options','choice','id');
        }
        foreach ($data['attributeFilters']??[] as $param=>$filter) {
            if ($filter['choice']==='') continue;
            $data['selectedAttributes'][$param]=$filter['choice'];
            $items=array_values(array_filter($items,static fn($item)=>in_array($filter['choice'],$item->product->editor['filterValues'][$filter['id']]??[],true)));
        }
        if($data['hidePriceFilters'] && ($query->minimum!==null || $query->maximum!==null || in_array($query->sort,['price_asc','price_desc'],true))){$data['error']='Фильтрация и сортировка по цене пока недоступны.';$status=400;}
        $data['query']=$query;$data['result']=(new ProductSearch())->search($items,$query);
        if($status===200 && $query->page>$data['result']['pages'])return new Response('Страница не найдена.',404);
        if(isset($data['seoTitle']) && $data['result']['page']>1)$data['seoTitle'].=' — Страница '.$data['result']['page'];
        if(isset($data['canonical']) && ($data['result']['page']>1 || !$data['selectedCategory']))$data['canonical'].='?page='.$data['result']['page'];
        $headers=[];
        if ($data['selectedCategory'] && $status===200 && $this->environment==='production') {
            $filtered=$hasAlias || array_diff_key($parameters,['page'=>true]) || (isset($parameters['page']) && $query->page===1);
            $data['robots']=$filtered || !empty($data['selectedCategory']['robots'])?'noindex, follow':'index, follow';
            $headers['X-Robots-Tag']=$data['robots'];
        }
        return new Response($this->view->render('pages/search',$data),$status,$headers);
    }
}
