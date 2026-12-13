<?php
declare(strict_types=1);
namespace Denors\Estimate;
use Denors\Import\ProductRepository;
use Denors\Catalog\CategoryLink;

/** Only known service IDs and source category IDs; never trust a submitted URL/name. */
final class CatalogContext
{
    public static function resolve(array $input,?ProductRepository $products):?array
    {
        $service=$input['catalog_service']??'';$key=$input['catalog_category']??'';
        if($service===''&&$key==='')return null;
        $services=require dirname(__DIR__,2).'/config/estimate-services.php';
        if(!is_string($service)||!isset($services[$service])||!is_string($key))throw new \InvalidArgumentException('Некорректный контекст услуги.');
        $category=null;
        if($key!==''){if(!$products)throw new \InvalidArgumentException('Категория недоступна.');foreach($products->categories() as $row)if($row['key']===$key){$category=$row;break;}if(!$category)throw new \InvalidArgumentException('Категория не найдена.');}
        return ['service'=>$service,'service_name'=>$services[$service]['name'],'category_key'=>$key,'category_name'=>$category['name']??'Каталог оборудования','source_path'=>$category?CategoryLink::href($category):'/shop/'];
    }
}
