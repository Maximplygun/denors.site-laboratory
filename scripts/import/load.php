<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__,2) . '/bootstrap/autoload.php';
$root = dirname(__DIR__,2);
$environment = \Denors\Support\Environment::load($root . '/.env');
$get = static fn (string $name, string $default = ''): string => $environment->get($name,$default);
$env = $get('APP_ENV','local'); $database = $get('DENORS_DB_NAME');
if (!in_array($env,['local','staging'],true) || !in_array($database,['denors_local','ci11012_denorstg'],true)) throw new RuntimeException('Import restricted to named Denors local/staging databases.');
$pdo = \Denors\Import\CatalogDatabase::connect($environment);
if((int)$pdo->query("SELECT GET_LOCK('denors_catalog_import',0)")->fetchColumn()!==1)throw new RuntimeException('Catalog import already running.');
if (in_array('--init-schema',$argv,true)) $pdo->exec(file_get_contents($root . '/database/schema/catalog.sql'));
$options=getopt('', ['apply','init-schema','package:']);
$package = json_decode(file_get_contents($options['package'] ?? $root . '/storage/import/products.json'),true,flags:JSON_THROW_ON_ERROR);
if (($package['version'] ?? 1) === 2 && ($package['zero_price_policy'] ?? '') !== 'include_without_price') throw new RuntimeException('Regenerate package: zero-price products must be included without a price.');
$images = is_file($root . '/storage/import/images.json') ? json_decode(file_get_contents($root . '/storage/import/images.json'),true,flags:JSON_THROW_ON_ERROR) : [];
$upsert = static function (string $table, array $values) use ($pdo): void {
    // Table/column identifiers are internal constants; only values originate in the export.
    $columns = array_keys($values); $names = implode(',',$columns);
    $updates = implode(',',array_map(static fn ($name) => "$name=VALUES($name)",$columns));
    $pdo->prepare('INSERT INTO ' . $table . '(' . $names . ') VALUES (' . implode(',',array_fill(0,count($columns),'?')) . ') ON DUPLICATE KEY UPDATE ' . $updates)->execute(array_values($values));
};
$pdo->beginTransaction();
try {
    $tables=['denors_products','denors_categories','denors_product_categories','denors_images','denors_product_images'];
    $before=[];
    foreach($tables as $table)$before[$table]=(int)$pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    if(in_array('--apply',$argv,true)){
        $backup=[];foreach($tables as $table)$backup[$table]=$pdo->query("SELECT * FROM $table")->fetchAll(PDO::FETCH_ASSOC);
        $folder=$root.'/storage/import/backups';if(!is_dir($folder))mkdir($folder,0700,true);
        $file=$folder.'/catalog-'.gmdate('YmdHis').'-'.bin2hex(random_bytes(4)).'.json';
        $bytes=json_encode($backup,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        if(file_put_contents($file,$bytes,LOCK_EX)!==strlen($bytes))throw new RuntimeException('Catalog backup failed.');
        chmod($file,0600);
    }
    // Explicit exclusions only: never delete merely because a product is absent from a file.
    $includedIds = array_column($package['products'], 'source_id');
    foreach ($package['excluded_products'] ?? [] as $excluded) {
        if (($package['version'] ?? 1) !== 2 || !is_int($excluded['source_id']) || in_array($excluded['source_id'], $includedIds, true)
            || $excluded['reason'] !== 'missing_price' || trim($excluded['price_source']) !== ''
            || \Denors\Import\ProductCsv::priceKopecks($excluded['price_source']) !== null) throw new RuntimeException('Invalid exclusion.');
        \Denors\Catalog\OriginalPath::validate($excluded['original_path']);
        $check = $pdo->prepare('SELECT source_id,original_path FROM denors_products WHERE source_id=? OR path_hash=? FOR UPDATE');
        $check->execute([$excluded['source_id'], hash('sha256', $excluded['original_path'])]);
        foreach ($check->fetchAll(PDO::FETCH_ASSOC) as $existing) {
            if ((int)$existing['source_id'] !== $excluded['source_id'] || $existing['original_path'] !== $excluded['original_path']) throw new RuntimeException('Excluded product identity/path conflict.');
        }
        foreach (['denors_product_categories', 'denors_product_images', 'denors_products'] as $table) {
            $pdo->prepare('DELETE FROM '.$table.' WHERE source_id=?')->execute([$excluded['source_id']]);
        }
    }
    foreach ($package['categories'] as $category) $upsert('denors_categories',['category_key'=>$category['key'],'name'=>$category['name'],'parent_key'=>$category['parent_key'],'chain_json'=>json_encode($category['chain'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
    foreach ($package['images'] as $key=>$url) {
        if (!\Denors\Import\ProductCsv::imageUrl($url)) throw new RuntimeException('Unsafe image URL.');
        $image = $images[$key] ?? [];
        if (($image['status']??'')==='ok') {
            if (!\Denors\Import\ProductCsv::imageUrl('https://denors.ru'.$image['path']) || !is_file($root.'/public'.$image['path']) || hash_file('sha256',$root.'/public'.$image['path'])!==$image['sha256']) throw new RuntimeException('Image bytes missing or checksum differs.');
        } else {
            $check=$pdo->prepare('SELECT local_path AS path,checksum AS sha256,mime,download_status AS status FROM denors_images WHERE image_key=?');$check->execute([$key]);$old=$check->fetch(PDO::FETCH_ASSOC);
            if($old && $old['status']==='ok')$image=$old;
        }
        $upsert('denors_images',['image_key'=>$key,'source_url'=>$url,'local_path'=>$image['path'] ?? null,'checksum'=>$image['sha256'] ?? null,'mime'=>$image['mime'] ?? null,'download_status'=>$image['status'] ?? 'pending']);
    }
    foreach ($package['products'] as $product) {
        if (($package['version'] ?? 1) === 2 && (trim($product['price_source'] ?? '') === ''
            || !array_key_exists('price_kopecks', $product)
            || $product['price_kopecks'] !== \Denors\Import\ProductCsv::priceKopecks($product['price_source']))) throw new RuntimeException('Product price does not match source.');
        $check=$pdo->prepare('SELECT source_id,original_path FROM denors_products WHERE source_id=? OR path_hash=? FOR UPDATE');
        $check->execute([$product['source_id'],hash('sha256',$product['original_path'])]);
        foreach($check->fetchAll(PDO::FETCH_ASSOC) as $existing) if((int)$existing['source_id']!==$product['source_id'] || $existing['original_path']!==$product['original_path']) throw new RuntimeException('Existing product identity/path conflict.');
        \Denors\Catalog\OriginalPath::validate($product['original_path']);
        $values = array_intersect_key($product,array_flip(['source_id','sku','name','h1','seo_title','seo_description','price_kopecks','description_text','source_description_html','original_url','original_path','stock_status']));
        $values['path_hash'] = hash('sha256',$product['original_path']);
        $values['source_payload'] = json_encode($product['source_rows'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        $values['import_hash'] = $package['source_sha256'];
        $upsert('denors_products',$values);
        $pdo->prepare('DELETE FROM denors_product_categories WHERE source_id=?')->execute([$product['source_id']]);
        foreach ($product['categories'] as $key) $upsert('denors_product_categories',['source_id'=>$product['source_id'],'category_key'=>$key]);
        $pdo->prepare('DELETE FROM denors_product_images WHERE source_id=?')->execute([$product['source_id']]);
        foreach ($product['images'] as $position=>$image) $upsert('denors_product_images',['source_id'=>$product['source_id'],'image_key'=>hash('sha256',$image['url']),'role'=>$image['role'],'position'=>$position]);
    }
    $counts = [];
    foreach (['denors_products','denors_categories','denors_product_categories','denors_images','denors_product_images'] as $table) $counts[$table] = (int)$pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    $apply = in_array('--apply',$argv,true);
    if ($apply) $pdo->commit(); else $pdo->rollBack();
    $entry=['at'=>gmdate('c'),'source_sha256'=>$package['source_sha256'],'applied'=>$apply,'before'=>$before,'counts'=>$counts,'excluded_products'=>count($package['excluded_products']??[])];
    file_put_contents($root.'/storage/import/import-log.jsonl',json_encode($entry,JSON_THROW_ON_ERROR)."\n",FILE_APPEND|LOCK_EX);
    echo json_encode(['applied'=>$apply,'counts'=>$counts,'excluded_products'=>$entry['excluded_products']],JSON_PRETTY_PRINT),"\n";
    $pdo->query("SELECT RELEASE_LOCK('denors_catalog_import')");
} catch (Throwable $error) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $error; }
