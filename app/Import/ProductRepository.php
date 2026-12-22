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
        $changes=new \Denors\Catalog\CatalogChanges($this->pdo);$changes->records();
        foreach($rows as &$row){$row=$changes->apply('category',$row['category_key'],$row);$row['key']=$row['category_key'];unset($row['category_key']);}unset($row);
        return $rows;
    }
    public function items(array $categoryKeys=[], string $suggestion=""): array
    {
        $sql='SELECT p.source_id,p.name,p.sku,p.description_text,p.original_path,p.price_kopecks,p.stock_status FROM denors_products p';
        $changes=new \Denors\Catalog\CatalogChanges($this->pdo);$changes->records();$ids=[];
        if($categoryKeys!==[]){$ids=$changes->productIdsForCategories($categoryKeys);if($ids===[])return [];$sql.=' WHERE p.source_id IN ('.implode(',',array_fill(0,count($ids),'?')).')';}
        if ($suggestion !== '' && !$categoryKeys) {
            // Use one literal term as a coarse filter. Admin overrides (including manufacturers)
            // must still pass through the same normalization and matching as /shop/.
            $term = explode(' ', $suggestion)[0];
            $like = '%'.strtr($term, ['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
            $sql .= " WHERE p.sku LIKE ? ESCAPE '!' OR p.name LIKE ? ESCAPE '!' OR p.description_text LIKE ? ESCAPE '!'";
            $ids = [$like, $like, $like];
            if ($changes->available()) {
                $sql .= " OR p.source_id IN (SELECT CAST(entity_key AS UNSIGNED) FROM denors_catalog_changes WHERE entity_kind='product')";
            }
        }
        $sql.=' ORDER BY p.source_id';$query=$this->pdo->prepare($sql);$query->execute($ids);$products=$query->fetchAll(PDO::FETCH_ASSOC);
        if (!$products) return [];
        $images = [];
        $imageSql = "SELECT pi.source_id,i.local_path FROM denors_product_images pi
            JOIN denors_images i ON pi.image_key=i.image_key WHERE i.download_status='ok'";
        $imageIds = $suggestion === '' ? [] : array_column($products,'source_id');
        if ($imageIds) $imageSql .= ' AND pi.source_id IN ('.implode(',',array_fill(0,count($imageIds),'?')).')';
        $imageQuery = $this->pdo->prepare($imageSql.' ORDER BY pi.position, pi.role');
        $imageQuery->execute($imageIds);
        foreach ($imageQuery as $row) $images[$row['source_id']] ??= $row['local_path'];
        $items=[];
        foreach($products as $p){$p=$changes->apply('product',(string)$p['source_id'],$p);
            $items[]=new \Denors\Catalog\SearchItem(new ProductDetails($p['name'],$p['description_text'],sku:$p['sku'],priceKopecks:$p['price_kopecks']===null?null:(int)$p['price_kopecks'],images:isset($images[$p['source_id']])?[$images[$p['source_id']]]:[],specifications:$p['specifications']??[],stockStatus:$p['stock_status'],manufacturer:$changes->manufacturerName($p['manufacturer_id']??null)),$p['original_path'],(int)$p['source_id']);}
        return $items;
    }
    /** ID memberships only: no product text/image hydration for category counts. */
    public function categoryOverview(array $categories):array
    {
        $tree=new \Denors\Catalog\CategoryTree($categories);$members=[];
        foreach($this->pdo->query('SELECT category_key,source_id FROM denors_product_categories') as $row)$members[(int)$row['source_id']][]=$row['category_key'];
        $changes=new \Denors\Catalog\CatalogChanges($this->pdo);
        foreach($changes->records() as $row)if($row['entity_kind']==='product'){$fields=json_decode($row['fields_json'],true,flags:JSON_THROW_ON_ERROR);if(isset($fields['categories']))$members[(int)$row['entity_key']]=$fields['categories'];}
        $direct=[];foreach($members as $id=>$keys)foreach($keys as $key)$direct[$key][$id]=true;
        $images=[];foreach($this->pdo->query("SELECT pi.source_id,i.local_path FROM denors_product_images pi JOIN denors_images i ON i.image_key=pi.image_key WHERE i.download_status='ok' ORDER BY pi.source_id,pi.position,pi.role") as $row)if(!isset($images[$row['source_id']]))$images[$row['source_id']]=$row['local_path'];
        $result=[];foreach($categories as $c){$ids=[];foreach($tree->descendants($c['key']) as $key)$ids+=($direct[$key]??[]);$image=$c['image_path']??null;$fallback=false;
            if(!$image)foreach(array_keys($ids) as $id)if(isset($images[$id])){$image=$images[$id];$fallback=true;break;}
            $result[$c['key']]=['count'=>count($ids),'image'=>$image,'representative'=>$fallback];
        }
        return $result;
    }
    public function productContext(int $id, array $categories, int $limit): array
    {
        $query = $this->pdo->prepare('SELECT category_key FROM denors_product_categories WHERE source_id=? ORDER BY category_key');
        $query->execute([$id]);
        $changes = new \Denors\Catalog\CatalogChanges($this->pdo);
        $fields = $changes->apply('product', (string)$id, ['categories'=>$query->fetchAll(PDO::FETCH_COLUMN)]);
        $nodes = array_column($categories, null, 'key');
        $category = null;
        foreach ($fields['categories'] as $key) {
            if (empty($nodes[$key]['original_path'])) continue;
            $category = $nodes[$key];
            if ($category['parent_key']) break;
        }
        $related = [];
        if ($category && $limit > 0) {
            $items = $this->items([$category['key']]);
            foreach (['instock','onbackorder'] as $status) {
                foreach ($items as $item) {
                    if ($item->sourceId === $id || $item->product->stockStatus !== $status) continue;
                    $related[$item->sourceId] = $item;
                    if (count($related) >= $limit) break 2;
                }
            }
        }
        return compact('category', 'related');
    }

    public function get(int $id): ProductDetails
    {
        $query=$this->pdo->prepare('SELECT * FROM denors_products WHERE source_id=?'); $query->execute([$id]); $p=$query->fetch(PDO::FETCH_ASSOC);
        if (!$p) throw new \RuntimeException('Product not found.');
        $changes=new \Denors\Catalog\CatalogChanges($this->pdo);$p=$changes->apply('product',(string)$id,$p);
        $query=$this->pdo->prepare("SELECT i.local_path FROM denors_product_images pi JOIN denors_images i ON pi.image_key=i.image_key WHERE pi.source_id=? AND i.download_status='ok' ORDER BY pi.position,pi.role");
        $query->execute([$id]);
        return new ProductDetails($p['name'],$p['description_text'],sku:$p['sku'],priceKopecks:$p['price_kopecks']===null?null:(int)$p['price_kopecks'],images:array_values(array_unique($query->fetchAll(PDO::FETCH_COLUMN))),specifications:$p['specifications']??[],h1:$p['h1'],seoTitle:$p['seo_title'],seoDescription:$p['seo_description'],stockStatus:$p['stock_status'],manufacturer:$changes->manufacturerName($p['manufacturer_id']??null));
    }
}
