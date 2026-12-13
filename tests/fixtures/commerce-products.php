<?php
declare(strict_types=1);
// Select real effective fixtures, so later manual catalog edits do not invalidate DB tests.
return static function(PDO $pdo):array{
    $changes=new \Denors\Catalog\CatalogChanges($pdo);$changes->records();$priced=null;$unknown=null;$unavailable=null;
    foreach($pdo->query('SELECT source_id,price_kopecks,original_path,stock_status FROM denors_products ORDER BY source_id') as $row){
        $row=$changes->apply('product',(string)$row['source_id'],$row);
        if($row['stock_status']==='outofstock'){$unavailable??=(int)$row['source_id'];continue;}
        if($row['price_kopecks']===null)$unknown??=(int)$row['source_id'];else $priced??=$row;
    }
    if(!$priced||!$unknown)throw new RuntimeException('Real effective priced and unpriced fixtures required.');
    return [$priced,$unknown,$unavailable];
};
