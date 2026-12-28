<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/autoload.php';
$root=dirname(__DIR__);$env=\Denors\Support\Environment::load($root.'/.env');$pdo=\Denors\Import\CatalogDatabase::connect($env);
$package=json_decode(file_get_contents($root.'/storage/import/categories.json'),true,flags:JSON_THROW_ON_ERROR);
$manifest=json_decode(file_get_contents($root.'/storage/import/images.json'),true,flags:JSON_THROW_ON_ERROR);
$siteUrl=new \Denors\Support\SiteUrl($env->get('APP_URL','https://denors.site-laboratory.ru'));
$repository=new \Denors\Import\ProductRepository($pdo);
$app=new \Denors\Application($root.'/resources/views',new \Denors\Import\ProductRepository($pdo),$siteUrl->origin);$checks=0;
$verifyGraph=static function(DOMXPath $xp,string $uri)use(&$checks,$siteUrl):void{
    foreach (['//h1','//title','//link[@rel="canonical"]','//meta[@name="robots"]','//meta[@name="description"]',
        '//meta[@property="og:title"]','//meta[@property="og:description"]','//meta[@property="og:url"]','//meta[@property="og:image"]',
        '//meta[@name="twitter:title"]','//meta[@name="twitter:card"]','//meta[@name="twitter:description"]','//meta[@name="twitter:image"]',
        '//script[@type="application/ld+json"]','//*[@id="catalog-cta-title"]'] as $selector) {
        $nodes=$xp->query($selector);
        if ($nodes->length!==1 || ($nodes->item(0)->tagName==='meta' && !trim($nodes->item(0)->getAttribute('content')))) throw new RuntimeException($uri.' '.$selector);
        ++$checks;
    }
    $json=json_decode($xp->query('//script[@type="application/ld+json"]')->item(0)->textContent,true,flags:JSON_THROW_ON_ERROR);
    $graph=array_column($json['@graph'],null,'@type');
    $canonical=$xp->query('//link[@rel="canonical"]')->item(0)->getAttribute('href');
    if (!isset($graph['Organization'],$graph['WebSite'],$graph['BreadcrumbList'],$graph['CollectionPage']) ||
        $graph['CollectionPage']['url']!==$canonical || $xp->query('//meta[@property="og:url"]')->item(0)->getAttribute('content')!==$canonical)
        throw new RuntimeException('Invalid collection graph '.$uri);
    ++$checks;
    $links=$xp->query('//a[@class="catalog-product__image"]');
    $list=$graph['ItemList']['itemListElement']??[];
    if (count($list)!==$links->length) throw new RuntimeException('List count '.$uri);
    foreach ($links as $i=>$link) if ($list[$i]['position']!==$i+1 || $list[$i]['url']!==$siteUrl->absolute($link->getAttribute('href'))) throw new RuntimeException('List order '.$uri);
    ++$checks;
};
foreach($package['categories'] as $category){
    $query=$pdo->prepare('SELECT * FROM denors_category_content WHERE category_key=?');$query->execute([$category['key']]);$row=$query->fetch(PDO::FETCH_ASSOC);
    foreach(['seo_title','seo_description','slug','image_url'] as $field){if(($row[$field]??null)!==$category[$field])throw new RuntimeException('Category field mismatch: '.$field);++$checks;}
    if((int)$row['source_term_id']!==$category['source_term_id'])throw new RuntimeException('Category term ID mismatch.');++$checks;
    $uri=$category['original_path']??('/shop/?category='.$category['key']);
    $response=$app->handle('GET',$uri);
    if($response->status!==200 || !str_contains($response->headers['X-Robots-Tag'],'noindex'))throw new RuntimeException('Category route failed.');++$checks;
    $doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="UTF-8">'.$response->body);$xpath=new DOMXPath($doc);
    $verifyGraph($xpath,$uri);
    if($xpath->query('//h1')->length!==1 || $xpath->query('//h1')->item(0)->textContent!==$category['name'])throw new RuntimeException('Category H1 mismatch.');++$checks;
    if($xpath->query('//title')->item(0)->textContent!==($category['seo_title']??$category['name'].' — Денорс'))throw new RuntimeException('Category title mismatch.');++$checks;
    $meta=$xpath->query('//meta[@name="description"]');
    if($category['seo_description']===null ? ($meta->length!==1 || !trim($meta->item(0)->getAttribute('content'))) : ($meta->length!==1 || $meta->item(0)->getAttribute('content')!==$category['seo_description']))throw new RuntimeException('Category meta description mismatch.');++$checks;
    $image=$xpath->query('//img[@class="search__category-image"]');
    if($category['image_url']===null){if($image->length!==0)throw new RuntimeException('Invented category image.');}
    else{
        $expected=$manifest[hash('sha256',$category['image_url'])];
        if($image->length!==1 || $image->item(0)->getAttribute('src')!==$expected['path'] || $image->item(0)->getAttribute('alt')!==$category['name'] || hash_file('sha256',$root.'/public'.$expected['path'])!==$expected['sha256'])throw new RuntimeException('Category image mismatch.');
    }++$checks;
    $children=array_values(array_filter($package['categories'],static fn($node)=>$node['parent_key']===$category['key'] && $node['original_path']!=='/product-category/misc/'));
    $section=$xpath->query('//section[@aria-labelledby="catalog-sections-title"]');
    if(count($children)===0 ? $section->length!==0 : $section->length!==1)throw new RuntimeException('Subcategory section visibility mismatch.');++$checks;
    $links=$xpath->query('//section[@aria-labelledby="catalog-sections-title"]//a[@class="catalog-category__main"]');
    if($links->length!==count($children))throw new RuntimeException('Subcategory link count mismatch.');++$checks;
    $expected=array_column($children,null,'key');
    foreach($links as $link){
        $child=null;foreach($expected as $candidate)if(\Denors\Catalog\CategoryLink::href($candidate)===$link->getAttribute('href')){$child=$candidate;break;}
        if(!$child || trim($link->textContent)!==$child['name'])throw new RuntimeException('Unrelated/missing child category link.');
        unset($expected[$child['key']]);++$checks;
    }
    if($package['version']===2){
        $db=$pdo->prepare('SELECT original_path,description_text FROM denors_categories WHERE category_key=?');$db->execute([$category['key']]);$core=$db->fetch(PDO::FETCH_ASSOC);
        if($core['original_path']!==$category['original_path'] || $core['description_text']!==$category['description_text'])throw new RuntimeException('URL/body DB mismatch.');++$checks;
        $canonical=$xpath->query('//link[@rel="canonical"]')->item(0)?->getAttribute('href');
        if($canonical!==$siteUrl->absolute($category['original_path']))throw new RuntimeException('Canonical differs from configured origin/path.');++$checks;
        $body=$xpath->query('//div[@class="search__category-description"]');
        $compact=static fn($text)=>preg_replace('/\s+/u','',$text);
        if ($compact($body->item(0)?->textContent??'')!==$compact($category['description_text'])) throw new RuntimeException('Category text changed '.$uri);
        ++$checks;
        if ($uri==='/product-category/video/analogovue_videokameru/' && !$xpath->query('//div[@class="search__category-description"]//li')->length) throw new RuntimeException('Lost list markup');
        $alias=$app->handle('GET','/shop/?category='.$category['key'].'&min=10&sort=price_desc&page=2');
        if($alias->status!==404 || isset($alias->headers['Location']))throw new RuntimeException('Obsolete category alias must not redirect or duplicate content.');++$checks;
        if($app->handle('HEAD',$uri)->status!==200 || $app->handle('POST',$uri)->status!==405)throw new RuntimeException('Category method handling failed.');++$checks;
        if($app->handle('GET',rtrim($uri,'/'))->status!==404)throw new RuntimeException('Category trailing slash normalized.');++$checks;
        $page2=$app->handle('GET',$uri.'?page=2');
        $doc2=new DOMDocument();@$doc2->loadHTML('<?xml encoding="UTF-8">'.$page2->body);$xp2=new DOMXPath($doc2);
        if($page2->status===200) $verifyGraph($xp2,$uri.'?page=2');
        if(str_contains($page2->body,'Страница 2 из') && ($xp2->query('//div[@class="search__category-description"]')->length!==0 || $xp2->query('//link[@rel="canonical"]')->item(0)?->getAttribute('href')!==$siteUrl->absolute($category['original_path']).'?page=2'))throw new RuntimeException('Category pagination SEO failed.');++$checks;
    }
}
$response=$app->handle('GET','/shop/?page=1');if(!str_contains($response->body,'Найдено товаров: 452'))throw new RuntimeException('Catalog counts changed.');++$checks;
if((int)$pdo->query('SELECT COUNT(*) FROM denors_category_content')->fetchColumn()!==54)throw new RuntimeException('Duplicate category content.');++$checks;
if($package['version']===2)foreach(['https://denors.site-laboratory.ru','https://denors.ru'] as $origin){
    $configuredApp=new \Denors\Application($root.'/resources/views',new \Denors\Import\ProductRepository($pdo),$origin);
    $uri=$package['categories'][0]['original_path'];$response=$configuredApp->handle('GET',$uri);
    $doc=new DOMDocument();@$doc->loadHTML('<?xml encoding="UTF-8">'.$response->body);$xpath=new DOMXPath($doc);
    if($response->status!==200 || $xpath->query('//link[@rel="canonical"]')->item(0)?->getAttribute('href')!==$origin.$uri)throw new RuntimeException('Configured domain switch failed.');++$checks;
}
echo "PASS: $checks category database/SEO/image checks.\n";
