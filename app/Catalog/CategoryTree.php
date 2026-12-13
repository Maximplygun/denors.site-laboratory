<?php
declare(strict_types=1);
namespace Denors\Catalog;

/** Ordered existing categories; hierarchy never inferred from names or URL segments. */
final readonly class CategoryTree
{
    public array $nodes;
    public function __construct(public array $categories)
    {
        $nodes=[];foreach($categories as $row)$nodes[$row['key']]=$row;$this->nodes=$nodes;
    }
    public function children(?string $parent=null):array{return array_values(array_filter($this->categories,static fn($c)=>($c['parent_key']?:null)===$parent));}
    public function ancestors(string $key):array
    {
        $result=[];$seen=[];
        while(isset($this->nodes[$key])&&!isset($seen[$key])){$seen[$key]=true;$row=$this->nodes[$key];array_unshift($result,$row);$key=$row['parent_key']??'';}
        return $result;
    }
    public function descendants(string $key):array
    {
        $keys=[$key];for($i=0;$i<count($keys);$i++)foreach($this->children($keys[$i]) as $c)if(!in_array($c['key'],$keys,true))$keys[]=$c['key'];return $keys;
    }
    public function issues():array
    {
        $issues=[];foreach($this->categories as $c){$seen=[];$key=$c['key'];while(isset($this->nodes[$key])){if(isset($seen[$key])){$issues[$c['key']]='cycle';break;}$seen[$key]=true;$parent=$this->nodes[$key]['parent_key'];if(!$parent)break;if(!isset($this->nodes[$parent])){$issues[$c['key']]='missing_parent';break;}$key=$parent;}}return $issues;
    }
}
