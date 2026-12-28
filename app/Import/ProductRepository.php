<?php
declare(strict_types=1);
namespace Denors\Import;
use PDO;
use Denors\Catalog\ProductDetails;
final readonly class ProductRepository
{
    public function __construct(private PDO $pdo) {}
    public function paths(bool $forSitemap=false): array
    {
        $changes=new \Denors\Catalog\CatalogChanges($this->pdo);
        $sql='SELECT source_id,original_path FROM denors_products';
        if ($changes->available()) {
            $hidden="JSON_UNQUOTE(JSON_EXTRACT(c.fields_json,'$.editor.published'))='false'";
            if ($forSitemap) $hidden.=" OR JSON_UNQUOTE(JSON_EXTRACT(c.fields_json,'$.editor.robots'))='noindex'";
            $sql.=" WHERE NOT EXISTS (SELECT 1 FROM denors_catalog_changes c WHERE c.entity_kind='product'
                AND c.entity_key=CAST(source_id AS CHAR) AND ($hidden))";
        }
        return $this->pdo->query($sql.' ORDER BY source_id')->fetchAll(PDO::FETCH_ASSOC);
    }
    /** Build the product portion for release review. No public staging endpoint. */
    public function sitemapXml(\Denors\Support\SiteUrl $site): string
    {
        return $this->urlSet($site,$this->paths(true));
    }

    private function urlSet(\Denors\Support\SiteUrl $site,array $rows): string
    {
        $xml=new \XMLWriter();
        $xml->openMemory();
        $xml->startDocument('1.0','UTF-8');
        $xml->startElementNS(null,'urlset','http://www.sitemaps.org/schemas/sitemap/0.9');
        foreach ($rows as $row) {
            $xml->startElement('url');
            $xml->writeElement('loc',$site->absolute($row['original_path']));
            $xml->endElement();
        }
        $xml->endDocument();
        return $xml->outputMemory();
    }

    public function categories(bool $includeDrafts=false): array
    {
        // New code must also work before the optional category-content import runs.
        $hasContent=(bool)$this->pdo->query("SHOW TABLES LIKE 'denors_category_content'")->fetchColumn();
        $rows=$this->pdo->query($hasContent
            ? 'SELECT c.category_key,c.name,c.parent_key,c.original_path,c.description_text,m.seo_title,m.seo_description,m.image_path FROM denors_categories c LEFT JOIN denors_category_content m ON m.category_key=c.category_key ORDER BY c.name'
            : 'SELECT category_key,name,parent_key,original_path,description_text FROM denors_categories ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
        $changes=new \Denors\Catalog\CatalogChanges($this->pdo);$changes->records();
        foreach($rows as &$row){$row=$changes->apply('category',$row['category_key'],$row);$row['key']=$row['category_key'];unset($row['category_key']);}unset($row);
        if ($includeDrafts) return $rows;
        $tree=new \Denors\Catalog\CategoryTree($rows);
        $hidden=[];
        foreach ($rows as $node) {
            if (!($node['published']??true)) $hidden+=array_fill_keys($tree->descendants($node['key']),true);
        }
        $rows=array_values(array_filter($rows,static fn($node)=>!isset($hidden[$node['key']])));
        foreach ($rows as &$node) {
            foreach (['image_path','hero_image','body_image','og_image','twitter_image'] as $field) {
                if (!empty($node[$field]) && !is_file(dirname(__DIR__,2).'/public'.$node[$field])) unset($node[$field]);
            }
        }
        unset($node);
        return $rows;
    }

    /** Fetch the original rich copy only for the open category, never for a whole menu. */
    public function categoryHtml(array $row): string
    {
        if (isset($row['body_html'])) return \Denors\Catalog\ProductHtml::clean($row['body_html']);
        $copy=trim($row['description_text']??'');
        if ($copy==='') return '';
        if (array_key_exists('seo_title',$row)) {
            $stmt=$this->pdo->prepare('SELECT source_payload FROM denors_category_content WHERE category_key=?');
            $stmt->execute([$row['key']]);
            $source=json_decode($stmt->fetchColumn()?:'{}',true)['Description']??'';
            if (is_string($source) && $source!=='' && ProductCsv::plainText($source)===$copy) {
                $safe=\Denors\Catalog\ProductHtml::clean($source);
                // WordPress exports can mix block HTML with unwrapped plain paragraphs.
                $parts=preg_split('~(<(h[234]|ul|ol|p|blockquote|table)>.*?</\2>)~su',$safe,-1,PREG_SPLIT_DELIM_CAPTURE);
                $html='';
                for ($i=0;$i<count($parts);$i+=3) {
                    foreach (preg_split('/\R{2,}/u',trim($parts[$i]),-1,PREG_SPLIT_NO_EMPTY) as $line) $html.='<p>'.$line.'</p>';
                    $html.=$parts[$i+1]??'';
                }
                $normalize=static fn($s)=>preg_replace('/\s+/u','',$s);
                if ($normalize(ProductCsv::plainText($html))===$normalize($copy)) return $html;
            }
        }
        $lines=preg_split('/\R+/u',$copy,-1,PREG_SPLIT_NO_EMPTY);
        return implode('',array_map(static fn($line)=>'<p>'.htmlspecialchars($line,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'</p>',$lines));
    }

    public function categorySitemapXml(\Denors\Support\SiteUrl $site): string
    {
        $rows=array_filter($this->categories(),static fn($row)=>empty($row['robots']) && !empty($row['original_path']));
        return $this->urlSet($site,$rows);
    }

    public function approvedRedirects(array $paths): array
    {
        $targets=array_column($paths,'original_path','source_id');
        $redirects=[];
        if (!(new \Denors\Catalog\CatalogChanges($this->pdo))->available()) return [];
        foreach ($this->pdo->query("SELECT entity_kind,entity_key,fields_json FROM denors_catalog_changes WHERE entity_kind='product' AND fields_json LIKE '%former_paths%'") as $row) {
            if ($row['entity_kind']!=='product' || !isset($targets[$row['entity_key']])) continue;
            $values=json_decode($row['fields_json'],true,flags:JSON_THROW_ON_ERROR);
            foreach ($values['editor']['former_paths']??[] as $old) $redirects[$old]=$targets[$row['entity_key']];
        }
        return $redirects;
    }

    public function filterAttributes(): array
    {
        return array_filter((new \Denors\Catalog\CatalogChanges($this->pdo))->attributes(),static fn($a)=>$a['filter']);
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
        $imageIds = $suggestion === '' && !$categoryKeys ? [] : array_column($products,'source_id');
        if ($imageIds) $imageSql .= ' AND pi.source_id IN ('.implode(',',array_fill(0,count($imageIds),'?')).')';
        $imageQuery = $this->pdo->prepare($imageSql.' ORDER BY pi.position, pi.role');
        $imageQuery->execute($imageIds);
        foreach ($imageQuery as $row) $images[$row['source_id']] ??= $row['local_path'];
        $items=[];$positions=[];
        foreach($products as $p){$p=$changes->apply('product',(string)$p['source_id'],$p);
            if (!($p['editor']['published']??true)) continue;
            $positions[$p['source_id']]=$p['editor']['position']??0;
            $p=$changes->present($p);
            if (isset($p['editor']['gallery'])) $images[$p['source_id']]=$p['editor']['gallery'][0]['path']??null;
            $items[]=new \Denors\Catalog\SearchItem(new ProductDetails($p['name'],$p['description_text'],sku:$p['sku'],priceKopecks:$p['price_kopecks']===null?null:(int)$p['price_kopecks'],images:isset($images[$p['source_id']])?[$images[$p['source_id']]]:[],editor:$p['editor']??[],specifications:$p['specifications']??[],stockStatus:$p['stock_status'],manufacturer:$changes->manufacturerName($p['manufacturer_id']??null)),$p['original_path'],(int)$p['source_id']);}
        usort($items,static fn($a,$b)=>$positions[$a->sourceId]<=>$positions[$b->sourceId]);
        return $items;
    }
    /** ID memberships only: no product text/image hydration for category counts. */
    public function categoryOverview(array $categories):array
    {
        $tree=new \Denors\Catalog\CategoryTree($categories);$members=[];
        foreach($this->pdo->query('SELECT category_key,source_id FROM denors_product_categories') as $row)$members[(int)$row['source_id']][]=$row['category_key'];
        $changes=new \Denors\Catalog\CatalogChanges($this->pdo);
        foreach($changes->records() as $row)if($row['entity_kind']==='product'){$fields=json_decode($row['fields_json'],true,flags:JSON_THROW_ON_ERROR);if(isset($fields['categories']))$members[(int)$row['entity_key']]=$fields['categories'];}
        foreach ($members as $id=>$keys) if (!($changes->apply('product',(string)$id,[])['editor']['published']??true)) unset($members[$id]);
        $direct=[];foreach($members as $id=>$keys)foreach($keys as $key)$direct[$key][$id]=true;
        $result = [];
        foreach ($categories as $category) {
            $ids = [];
            foreach ($tree->descendants($category['key']) as $key) $ids += $direct[$key] ?? [];
            $result[$category['key']] = ['count'=>count($ids), 'image'=>$category['image_path'] ?? null];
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
        $editor=$fields['editor']??[];
        if (isset($nodes[$editor['primary']??''])) $category=$nodes[$editor['primary']];
        $related = $compatible = $accessories = [];
        $manual=array_unique(array_merge($editor['related']??[],$editor['accessories']??[],$editor['compatible']??[]));
        if ($manual && $limit>0) {
            $indexed=[];
            foreach ($this->items() as $item) $indexed[$item->sourceId]=$item;
            $groups=['related'=>&$related,'accessories'=>&$accessories,'compatible'=>&$compatible];
            foreach ($groups as $group=>&$items) {
                foreach ($editor[$group]??[] as $other) {
                    if (isset($indexed[$other]) && $other!==$id) $items[$other]=$indexed[$other];
                }
            }
            unset($items);
        }
        if (!$related && $category && $limit > 0) {
            $items = $this->items([$category['key']]);
            foreach (['instock','onbackorder'] as $status) {
                foreach ($items as $item) {
                    if ($item->sourceId === $id || in_array($item->sourceId,$manual,true) || $item->product->stockStatus !== $status) continue;
                    $related[$item->sourceId] = $item;
                    if (count($related) >= $limit) break 2;
                }
            }
        }
        $ancestors=[];
        $parent=$category['parent_key']??null;
        while ($parent && isset($nodes[$parent]) && !isset($ancestors[$parent])) {
            $ancestors[$parent]=$nodes[$parent];
            $parent=$nodes[$parent]['parent_key'];
        }
        $ancestors=array_reverse($ancestors);
        return compact('category','related','accessories','compatible','ancestors');
    }

    public function get(int $id): ProductDetails
    {
        $query=$this->pdo->prepare('SELECT * FROM denors_products WHERE source_id=?'); $query->execute([$id]); $p=$query->fetch(PDO::FETCH_ASSOC);
        if (!$p) throw new \RuntimeException('Product not found.');
        $changes=new \Denors\Catalog\CatalogChanges($this->pdo);$p=$changes->apply('product',(string)$id,$p);
        $query=$this->pdo->prepare("SELECT i.local_path FROM denors_product_images pi JOIN denors_images i ON pi.image_key=i.image_key WHERE pi.source_id=? AND i.download_status='ok' ORDER BY pi.position,pi.role");
        $query->execute([$id]);
        $p=$changes->present($p);
        $editor=$p['editor']??[];
        $payload=json_decode($p['source_payload']??'[]',true);
        $source=($payload['source_rows']??$payload)[0]??[];
        $import=ProductCsv::metadata($source);
        if (!isset($editor['attributes']) && empty($p['specifications'])) $p['specifications']=$import['specifications']??[];
        $editor['alts']=$import['alts']??[];
        // The old importer used the display name for absent Yoast titles.
        if (empty($source[11]) && $p['seo_title']===($source[2]??$p['name'])) $editor['title_fallback']=true;
        $images=array_values(array_unique($query->fetchAll(PDO::FETCH_COLUMN)));
        return new ProductDetails($p['name'],$p['description_text'],sku:$p['sku'],priceKopecks:$p['price_kopecks']===null?null:(int)$p['price_kopecks'],images:isset($editor['gallery'])?array_column($editor['gallery'],'path'):$images,editor:$editor,specifications:$p['specifications']??[],h1:$p['h1'],seoTitle:$p['seo_title'],seoDescription:$p['seo_description'],stockStatus:$p['stock_status'],manufacturer:$changes->manufacturerName($p['manufacturer_id']??null) ?: (($import['brand']??'') ?: null));
    }
}
