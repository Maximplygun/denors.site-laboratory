<?php
declare(strict_types=1);
namespace Denors\Commerce;
use PDO;

/** Shared authoritative product snapshot for both cart and estimate. */
final readonly class ProductSelection
{
    public function __construct(private PDO $pdo) {}
    public function items(array $selection, bool $lock=false): array
    {
        $result=[];
        $changes=new \Denors\Catalog\CatalogChanges($this->pdo);
        foreach ($selection as $id=>$quantity) {
            if (!is_int($quantity) || $quantity<1 || $quantity>Cart::MAX_QUANTITY) throw new \InvalidArgumentException('Проверьте количество товаров.');
            $q=$this->pdo->prepare('SELECT source_id,name,sku,price_kopecks,original_path,stock_status FROM denors_products WHERE source_id=?'.($lock?' FOR UPDATE':''));
            $q->execute([$id]); $p=$q->fetch(PDO::FETCH_ASSOC);
            if ($p) {
                $p=$changes->apply('product',(string)$id,$p,$lock);
                if (!($p['editor']['published']??true)) $p=null;
            }
            if (!$p) {$result[]=['source_id'=>(int)$id,'quantity'=>$quantity,'name'=>'Товар недоступен','sku'=>'','original_path'=>null,'price_kopecks'=>null,'stock_status'=>'missing'];continue;}
            if (!empty($p['editor']['sale'])) $p['price_kopecks']=$p['editor']['sale'];
            $p=array_intersect_key($p,array_flip(['source_id','name','sku','price_kopecks','original_path','stock_status']));
            $p['source_id']=(int)$p['source_id']; $p['price_kopecks']=$p['price_kopecks']===null?null:(int)$p['price_kopecks']; $p['quantity']=$quantity; $result[]=$p;
        }
        return $result;
    }
}
