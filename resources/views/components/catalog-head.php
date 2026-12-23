<?php
$origin = $data['siteUrl']->absolute('/');
$url = $data['canonical'];
$preview = $data['siteUrl']->absolute('/assets/images/catalog-social.png');
$socialTitle = $seo['overridden'] ? $seo['title'] : 'Каталог оборудования систем безопасности — Денорс';
$items = [];
foreach ($data['categoryTree']->children() as $node) {
    $path = \Denors\Catalog\CategoryLink::href($node);
    $items[] = ['@type'=>'ListItem', 'position'=>count($items)+1, 'name'=>$node['name'],
        'url'=>$data['siteUrl']->origin.$path];
}
$organization = ['@type'=>'Organization', '@id'=>$origin.'#organization', 'name'=>'Денорс',
    'legalName'=>'ООО «ДЕНОРС»', 'url'=>$origin, 'address'=>\Denors\Support\ContactChannels::ADDRESS];
foreach (($data['contactChannels'] ?? \Denors\Support\ContactChannels::defaults())->channels as $channel) {
    if (str_starts_with($channel['href'],'tel:')) $organization['telephone'][] = substr($channel['href'],4);
    if (str_starts_with($channel['href'],'mailto:')) $organization['email'] = substr($channel['href'],7);
}
$graph = [
    $organization,
    ['@type'=>'WebSite', '@id'=>$origin.'#website', 'url'=>$origin, 'name'=>'Денорс',
        'inLanguage'=>'ru-RU', 'publisher'=>['@id'=>$origin.'#organization']],
    ['@type'=>'BreadcrumbList', '@id'=>$url.'#breadcrumbs', 'itemListElement'=>[
        ['@type'=>'ListItem','position'=>1,'name'=>'Главная','item'=>$origin],
        ['@type'=>'ListItem','position'=>2,'name'=>'Каталог оборудования','item'=>$url],
    ]],
    ['@type'=>'CollectionPage', '@id'=>$url.'#catalog', 'name'=>$seo['title'], 'url'=>$url,
        'description'=>$seo['description'], 'inLanguage'=>'ru-RU', 'isPartOf'=>['@id'=>$origin.'#website'],
        'breadcrumb'=>['@id'=>$url.'#breadcrumbs'], 'mainEntity'=>['@id'=>$url.'#categories']],
    ['@type'=>'ItemList', '@id'=>$url.'#categories', 'numberOfItems'=>count($items), 'itemListElement'=>$items],
];
$tags = ['title'=>$socialTitle,'description'=>$seo['description'],'image'=>$preview,'image:alt'=>'Денорс — оборудование систем безопасности'];
?>
<link rel="icon" href="/assets/images/catalog-mark.svg" type="image/svg+xml">
<meta property="og:type" content="website">
<meta property="og:url" content="<?= $escape($url) ?>">
<meta property="og:site_name" content="Денорс">
<meta property="og:locale" content="ru_RU">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<?php foreach ($tags as $tag=>$content): ?>
<meta property="og:<?= $tag ?>" content="<?= $escape($content) ?>">
<meta name="twitter:<?= $tag ?>" content="<?= $escape($content) ?>">
<?php endforeach; ?>
<script type="application/ld+json"><?= json_encode(['@context'=>'https://schema.org','@graph'=>$graph],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_THROW_ON_ERROR) ?></script>
