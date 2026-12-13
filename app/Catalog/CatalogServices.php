<?php
declare(strict_types=1);
namespace Denors\Catalog;
final class CatalogServices
{
    public static function resolve(CategoryTree $tree,?string $category,array $config):array
    {
        $result=$config['defaults'];
        if($category!==null)foreach($tree->ancestors($category) as $ancestor)foreach($config['categories'][$ancestor['key']]??[] as $service=>$fields)if(isset($result[$service]))$result[$service]=array_replace($result[$service],$fields);
        return $result;
    }
}
