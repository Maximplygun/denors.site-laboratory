<?php
$origin = $data['siteUrl']->absolute('/');
$url = $data['canonical'];
$category=$selectedCategory??[];
$previewPath=$category['hero_image']??$category['image_path']??'/assets/images/catalog-social.png';
$preview=$data['siteUrl']->absolute($previewPath);
$socialTitle=$selectedCategory || $seo['overridden'] ? $seo['title'] : 'Каталог оборудования систем безопасности — Денорс';
$items=[];
if ($selectedCategory) {
    foreach ($result['items'] as $item) {
        $items[]=['@type'=>'ListItem','position'=>count($items)+1,'name'=>$item->product->title,
            'url'=>$data['siteUrl']->absolute($item->originalPath)];
    }
} else {
    foreach ($categoryCards as $node) {
        $items[]=['@type'=>'ListItem','position'=>count($items)+1,'name'=>$node['name'],
            'url'=>$data['siteUrl']->origin.\Denors\Catalog\CategoryLink::href($node)];
    }
}
$listId=$url.($selectedCategory?'#products':'#categories');
$trail=[];
foreach ($breadcrumbs as $i=>$crumb) {
    $trail[]=['@type'=>'ListItem','position'=>$i+1,'name'=>$crumb['name'],'item'=>$data['siteUrl']->origin.$crumb['path']];
}
$organization = ['@type'=>'Organization', '@id'=>$origin.'#organization', 'name'=>'Денорс',
    'logo'=>$data['siteUrl']->absolute('/assets/images/denors-indigo-v1.png'),'legalName'=>'ООО «ДЕНОРС»', 'url'=>$origin, 'address'=>\Denors\Support\ContactChannels::ADDRESS];
foreach (($data['contactChannels'] ?? \Denors\Support\ContactChannels::defaults())->channels as $channel) {
    if (str_starts_with($channel['href'],'tel:')) $organization['telephone'][] = substr($channel['href'],4);
    if (str_starts_with($channel['href'],'mailto:')) $organization['email'] = substr($channel['href'],7);
}
$graph = [
    $organization,
    ['@type'=>'WebSite', '@id'=>$origin.'#website', 'url'=>$origin, 'name'=>'Денорс',
        'inLanguage'=>'ru-RU', 'publisher'=>['@id'=>$origin.'#organization']],
    ['@type'=>'BreadcrumbList', '@id'=>$url.'#breadcrumbs', 'itemListElement'=>$trail],
    ['@type'=>'CollectionPage', '@id'=>$url.'#catalog', 'name'=>$seo['title'], 'url'=>$url,
        'description'=>$seo['description'], 'inLanguage'=>'ru-RU', 'isPartOf'=>['@id'=>$origin.'#website'],
        'breadcrumb'=>['@id'=>$url.'#breadcrumbs'], ...($items?['mainEntity'=>['@id'=>$listId]]:[])],
];
if ($items) $graph[]=['@type'=>'ItemList','@id'=>$listId,'numberOfItems'=>count($items),'itemListElement'=>$items];
$defaults=['title'=>$socialTitle,'description'=>$seo['description'],'image'=>$preview,
    'image:alt'=>($category['alt']??'') ?: ($category['name']??'Денорс — оборудование систем безопасности')];
$tags=[];
foreach (['og','twitter'] as $network) {
    foreach ($defaults as $tag=>$fallback) {
        $override=$category[$network.'_'.$tag]??'';
        $tags[$network][$tag]=$override!==''?($tag==='image'?$data['siteUrl']->absolute($override):$override):$fallback;
    }
}
?>
<link rel="icon" href="/assets/images/catalog-mark.svg" type="image/svg+xml">
<meta property="og:type" content="website">
<meta property="og:url" content="<?= $escape($url) ?>">
<meta property="og:site_name" content="Денорс">
<meta property="og:locale" content="ru_RU">
<?php if($tags['og']['image']===$origin.'assets/images/catalog-social.png'): ?>
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<?php endif; ?>
<meta name="twitter:card" content="<?= $tags['twitter']['image']===$origin.'assets/images/catalog-social.png'?'summary_large_image':'summary' ?>">
<?php foreach($tags as $network=>$values): foreach($values as $tag=>$content): if($content===null || $content==='') continue; ?>
<meta <?= $network==='og'?'property':'name' ?>="<?= $network ?>:<?= $tag ?>" content="<?= $escape($content) ?>">
<?php endforeach; endforeach; ?>
<script type="application/ld+json"><?= json_encode(['@context'=>'https://schema.org','@graph'=>$graph],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_THROW_ON_ERROR) ?></script>
