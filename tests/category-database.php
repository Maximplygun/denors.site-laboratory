<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/autoload.php';
$root=dirname(__DIR__);$env=\Denors\Support\Environment::load($root.'/.env');$pdo=\Denors\Import\CatalogDatabase::connect($env);
$package=json_decode(file_get_contents($root.'/storage/import/categories.json'),true,flags:JSON_THROW_ON_ERROR);
$manifest=json_decode(file_get_contents($root.'/storage/import/images.json'),true,flags:JSON_THROW_ON_ERROR);
$app=new \Denors\Application($root.'/resources/views',new \Denors\Import\ProductRepository($pdo));$checks=0;
foreach($package['categories'] as $category){
    $query=$pdo->prepare('SELECT * FROM denors_category_content WHERE category_key=?');$query->execute([$category['key']]);$row=$query->fetch(PDO::FETCH_ASSOC);
    foreach(['seo_title','seo_description','slug','image_url'] as $field){if(($row[$field]??null)!==$category[$field])throw new RuntimeException('Category field mismatch: '.$field);++$checks;}
    if((int)$row['source_term_id']!==$category['source_term_id'])throw new RuntimeException('Category term ID mismatch.');++$checks;
    $response=$app->handle('GET','/shop/?category='.$category['key']);
    if($response->status!==200 || !str_contains($response->headers['X-Robots-Tag'],'noindex'))throw new RuntimeException('Category route failed.');++$checks;
    $doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="UTF-8">'.$response->body);$xpath=new DOMXPath($doc);
    if($xpath->query('//h1')->length!==1 || $xpath->query('//h1')->item(0)->textContent!==$category['name'])throw new RuntimeException('Category H1 mismatch.');++$checks;
    if($xpath->query('//title')->item(0)->textContent!==($category['seo_title']??$category['name'].' — Денорс'))throw new RuntimeException('Category title mismatch.');++$checks;
    $meta=$xpath->query('//meta[@name="description"]');
    if($category['seo_description']===null ? $meta->length!==0 : ($meta->length!==1 || $meta->item(0)->getAttribute('content')!==$category['seo_description']))throw new RuntimeException('Category meta description mismatch.');++$checks;
    $image=$xpath->query('//img[@class="search__category-image"]');
    if($category['image_url']===null){if($image->length!==0)throw new RuntimeException('Invented category image.');}
    else{
        $expected=$manifest[hash('sha256',$category['image_url'])];
        if($image->length!==1 || $image->item(0)->getAttribute('src')!==$expected['path'] || $image->item(0)->getAttribute('alt')!==$category['name'] || hash_file('sha256',$root.'/public'.$expected['path'])!==$expected['sha256'])throw new RuntimeException('Category image mismatch.');
    }++$checks;
    $children=array_values(array_filter($package['categories'],static fn($node)=>$node['parent_key']===$category['key']));
    $section=$xpath->query('//section[@aria-labelledby="category-children-title"]');
    if(count($children)===0 ? $section->length!==0 : $section->length!==1)throw new RuntimeException('Subcategory section visibility mismatch.');++$checks;
    $links=$xpath->query('//section[@aria-labelledby="category-children-title"]//a');
    if($links->length!==count($children))throw new RuntimeException('Subcategory link count mismatch.');++$checks;
    $expected=array_column($children,null,'key');
    foreach($links as $link){
        parse_str(parse_url($link->getAttribute('href'),PHP_URL_QUERY),$params);$child=$expected[$params['category']??'']??null;
        if(!$child || trim($link->textContent)!==$child['name'] || $link->getAttribute('href')!=='/shop/?category='.$child['key'])throw new RuntimeException('Unrelated/missing child category link.');
        unset($expected[$child['key']]);++$checks;
    }
}
$response=$app->handle('GET','/shop/');if(!str_contains($response->body,'Категории и подкатегории: 54') || !str_contains($response->body,'Найдено товаров: 451'))throw new RuntimeException('Catalog counts changed.');++$checks;
if((int)$pdo->query('SELECT COUNT(*) FROM denors_category_content')->fetchColumn()!==54)throw new RuntimeException('Duplicate category content.');++$checks;
echo "PASS: $checks category database/SEO/image checks.\n";
