<?php
declare(strict_types=1);
namespace Denors\Import;
use PDO;
use Denors\Catalog\ProductDetails;
final readonly class ProductRepository
{
    public function __construct(private PDO $pdo) {}
    public function paths(): array { return $this->pdo->query('SELECT source_id,original_path FROM denors_products ORDER BY source_id')->fetchAll(PDO::FETCH_ASSOC); }
    public function categories(): array
    {
        // New code must also work before the optional category-content import runs.
        $hasContent=(bool)$this->pdo->query("SHOW TABLES LIKE 'denors_category_content'")->fetchColumn();
        $rows=$this->pdo->query($hasContent
            ? 'SELECT c.category_key,c.name,c.parent_key,c.original_path,c.description_text,m.seo_title,m.seo_description,m.image_path FROM denors_categories c LEFT JOIN denors_category_content m ON m.category_key=c.category_key ORDER BY c.name'
            : 'SELECT category_key,name,parent_key,original_path,description_text FROM denors_categories ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
        foreach($rows as &$row){$row['key']=$row['category_key'];unset($row['category_key']);}unset($row);
        return $rows;
    }
    public function items(array $categoryKeys=[]): array
    {
        $sql='SELECT p.source_id,p.name,p.sku,p.description_text,p.original_path,p.price_kopecks FROM denors_products p';
        if($categoryKeys!==[])$sql.=' WHERE EXISTS (SELECT 1 FROM denors_product_categories pc WHERE pc.source_id=p.source_id AND pc.category_key IN ('.implode(',',array_fill(0,count($categoryKeys),'?')).'))';
        $sql.=' ORDER BY p.source_id';$query=$this->pdo->prepare($sql);$query->execute($categoryKeys);$products=$query->fetchAll(PDO::FETCH_ASSOC);
        $images=[];
        foreach($this->pdo->query("SELECT pi.source_id,i.local_path FROM denors_product_images pi JOIN denors_images i ON pi.image_key=i.image_key WHERE i.download_status='ok' ORDER BY pi.position") as $row)if(!isset($images[$row['source_id']]))$images[$row['source_id']]=$row['local_path'];
        $items=[];
        foreach($products as $p)$items[]=new \Denors\Catalog\SearchItem(new ProductDetails($p['name'],$p['description_text'],sku:$p['sku'],priceKopecks:$p['price_kopecks']===null?null:(int)$p['price_kopecks'],images:isset($images[$p['source_id']])?[$images[$p['source_id']]]:[]),$p['original_path']);
        return $items;
    }
    public function get(int $id): ProductDetails
    {
        $query=$this->pdo->prepare('SELECT * FROM denors_products WHERE source_id=?'); $query->execute([$id]); $p=$query->fetch(PDO::FETCH_ASSOC);
        if (!$p) throw new \RuntimeException('Product not found.');
        $query=$this->pdo->prepare("SELECT i.local_path FROM denors_product_images pi JOIN denors_images i ON pi.image_key=i.image_key WHERE pi.source_id=? AND i.download_status='ok' ORDER BY pi.position,pi.role");
        $query->execute([$id]);
        return new ProductDetails($p['name'],$p['description_text'],sku:$p['sku'],priceKopecks:$p['price_kopecks']===null?null:(int)$p['price_kopecks'],images:array_values(array_unique($query->fetchAll(PDO::FETCH_COLUMN))),h1:$p['h1'],seoTitle:$p['seo_title'],seoDescription:$p['seo_description'],stockStatus:$p['stock_status']);
    }
}
