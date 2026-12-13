<?php
$query = $data['query'] ?? null;
$result = $data['result'] ?? null;
$action = $data['action'] ?? '';
if (!$query instanceof \Denors\Catalog\SearchQuery || !is_array($result)) throw new \InvalidArgumentException('Search presentation is required.');
\Denors\Catalog\OriginalPath::validate($action);
$values = $data['values'] ?? $query->parameters();
$value = static fn (string $key): string => isset($values[$key]) && is_string($values[$key]) ? $values[$key] : '';
$pageUrl = static function(int $page)use($action,$query,$data):string{
    $parameters=array_filter($query->parameters(),static fn($value,$key)=>$value!=='' && !($key==='sort' && $value==='default'),ARRAY_FILTER_USE_BOTH);
    $parameters+=($data['extraParameters']??[]);
    if($page>1||($action==='/shop/'&&($data['catalogLanding']??false)===false))$parameters['page']=$page;
    return $action.($parameters===[]?'':'?'.http_build_query($parameters,'','&',PHP_QUERY_RFC3986));
};
$seo=\Denors\Seo\SeoMetadata::resolve($data,$data['canonical']??'', $data['seoTitle']??(($data['heading']??'Поиск оборудования').' — Денорс'),$data['seoDescription']??null);
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= $escape($seo['title']) ?></title>
    <?php if (!empty($seo['description'])): ?><meta name="description" content="<?= $escape($seo['description']) ?>"><?php endif; ?>
    <?php if (!empty($data['canonical'])): ?><link rel="canonical" href="<?= $escape($data['canonical']) ?>"><?php endif; ?>
    <?php if($seo['overridden']): ?><meta property="og:title" content="<?= $escape($seo['title']) ?>"><meta property="og:description" content="<?= $escape($seo['description']) ?>"><meta name="twitter:title" content="<?= $escape($seo['title']) ?>"><meta name="twitter:description" content="<?= $escape($seo['description']) ?>"><?php endif; ?>
    <?php require dirname(__DIR__) . '/components/site-styles.php'; ?>
    <link rel="stylesheet" href="/assets/css/search.css?v=catalog-ui1">
</head>
<body class="site-page">
    <a class="skip-link" href="#main">К содержимому</a>
    <?php require dirname(__DIR__) . '/components/site-header.php'; ?>
    <main class="container search catalog" id="main" tabindex="-1">
<?php
$isLanding=$data['catalogLanding']??false;$tree=$data['categoryTree']??new \Denors\Catalog\CategoryTree($data['categories']??[]);$selectedCategory=$data['selectedCategory']??null;
$categoryCards=$isLanding?$tree->children():($data['subcategories']??[]);$categoryGridTitle=$isLanding?'Разделы оборудования':'Подкатегории';
$ancestors=$selectedCategory?$tree->ancestors($selectedCategory['key']):[];
$activeFilterCount=(int)($query->text!=='')+(int)($query->minimum!==null)+(int)($query->maximum!==null);
$contextCategory=$selectedCategory['key']??'';
$serviceCopy=\Denors\Catalog\CatalogServices::resolve($tree,$selectedCategory['key']??null,require dirname(__DIR__,3).'/config/catalog-services.php');
$installationHref='/estimate/?'.http_build_query(['service'=>'installation']+($contextCategory!==''?['category'=>$contextCategory]:[]));
$maintenanceHref='#site-contacts';$ctaImage=null;foreach($data['categoryMetrics']??[] as $metric)if($metric['image']&&$metric['count']>0){$ctaImage=$metric['image'];break;}
$breadcrumbs=[['name'=>'Главная','path'=>'/'],['name'=>'Каталог оборудования','path'=>'/shop/']];foreach($ancestors as $node)$breadcrumbs[]=['name'=>$node['name'],'path'=>\Denors\Catalog\CategoryLink::href($node)];
?>
<nav class="catalog-breadcrumbs" aria-label="Хлебные крошки"><?php foreach($breadcrumbs as $index=>$crumb): ?><?php if($index): ?><span aria-hidden="true">/</span><?php endif; ?><?php if($index===array_key_last($breadcrumbs)): ?><span aria-current="page"><?= $escape($crumb['name']) ?></span><?php else: ?><a href="<?= $escape($crumb['path']) ?>"><?= $escape($crumb['name']) ?></a><?php endif; ?><?php endforeach; ?></nav>
<div class="catalog-heading"><div><h1><?= $escape($data['heading']??'Поиск оборудования') ?></h1><p class="catalog-intro"><?= $escape($selectedCategory?($data['seoDescription']?:'Оборудование для вашей системы безопасности. Подбор, монтаж и обслуживание — с помощью специалистов Денорс.'):'Подберите оборудование для видеонаблюдения, сигнализации и контроля доступа. Поможем с выбором, монтажом и расчётом стоимости системы.') ?></p></div><?php if(!empty($data['categoryImage'])): ?><img class="search__category-image" src="<?= $escape($data['categoryImage']) ?>" alt="<?= $escape($data['heading']) ?>" width="96" height="80"><?php endif; ?></div>
<?php if($isLanding): ?>
<form class="catalog-search" action="/shop/" method="get" role="search" aria-label="Поиск оборудования"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="10" cy="10" r="6"/><path d="m15 15 6 6"/></svg><label class="visually-hidden" for="catalog-main-q">Название, артикул или описание</label><input id="catalog-main-q" type="search" name="q" maxlength="120" placeholder="Найти оборудование по названию или артикулу"><button class="catalog-search-clear" type="button" data-catalog-clear aria-label="Очистить поиск" hidden>×</button><button class="button catalog-buy">Найти</button></form>
<?php require dirname(__DIR__).'/components/catalog-category-grid.php'; ?>
<?php else: ?>
<?php if(isset($data['error'])): ?><div class="search__error" id="search-error" role="alert"><?= $escape($data['error']) ?></div><?php endif; ?>
<?php require dirname(__DIR__).'/components/catalog-category-grid.php'; ?>
<?php if(!$categoryCards&&$selectedCategory): $siblings=$tree->children($selectedCategory['parent_key']?:null); ?><nav class="catalog-siblings" aria-label="Смежные категории"><?php foreach($siblings as $sibling): ?><a href="<?= $escape(\Denors\Catalog\CategoryLink::href($sibling)) ?>"<?= $sibling['key']===$selectedCategory['key']?' aria-current="page"':'' ?>><?= $escape($sibling['name']) ?></a><?php endforeach; ?></nav><?php endif; ?>
<?php if($categoryCards&&$selectedCategory)require dirname(__DIR__).'/components/catalog-cta.php'; ?>
<div class="catalog-toolbar"><div><h2 id="search-results-title">Найдено товаров: <?= $result['total'] ?></h2><?php if(!$selectedCategory): ?><a href="/shop/">← К разделам каталога</a><?php endif; ?></div><div id="catalog-sort-desktop"><?php require dirname(__DIR__).'/components/catalog-sort.php'; ?></div><button class="button button--secondary catalog-filter-trigger" type="button" data-catalog-filters aria-controls="catalog-filter-dialog" aria-expanded="false" hidden>Фильтры и сортировка<?= $activeFilterCount?' · '.$activeFilterCount:'' ?></button></div>
<div class="catalog-results-layout"><div id="catalog-filter-desktop"><aside class="catalog-filters" id="catalog-filter-panel" aria-label="Фильтры каталога"><?php require dirname(__DIR__).'/components/catalog-filters.php'; ?></aside></div><section class="search__results" aria-labelledby="search-results-title">
<?php if($query->text!==''||$query->minimum!==null||$query->maximum!==null): ?><div class="catalog-active-filters"><?php if($query->text!==''): ?><span>Поиск: <?= $escape($query->text) ?></span><?php endif; ?><?php if($query->minimum!==null): ?><span>От <?= $escape(\Denors\Support\Money::format($query->minimum)) ?></span><?php endif; ?><?php if($query->maximum!==null): ?><span>До <?= $escape(\Denors\Support\Money::format($query->maximum)) ?></span><?php endif; ?><a href="<?= $escape($action) ?>">Сбросить</a></div><?php endif; ?>
<?php if(!isset($data['error'])): ?>
<?php if($result['total']===0): ?><div class="search__empty stack"><h3>Ничего не найдено</h3><p class="muted">Измените запрос или диапазон цены.</p><a href="<?= $escape($action) ?>">Сбросить условия поиска</a></div><?php else: ?><ul class="search__grid" role="list"><?php foreach($result['items'] as $item)require dirname(__DIR__).'/components/catalog-product-card.php'; ?></ul><?php endif; ?>
<?php if($result['pages']>1): ?><nav class="search__pagination" aria-label="Страницы результатов"><?php if($result['page']>1): ?><a class="button button--secondary" href="<?= $escape($pageUrl($result['page']-1)) ?>">Предыдущая</a><?php endif; ?><span>Страница <?= $result['page'] ?> из <?= $result['pages'] ?></span><?php if($result['page']<$result['pages']): ?><a class="button button--secondary" href="<?= $escape($pageUrl($result['page']+1)) ?>">Следующая</a><?php endif; ?></nav><?php endif; ?>
<?php endif; ?></section></div>
<dialog class="catalog-filter-dialog" id="catalog-filter-dialog" aria-labelledby="catalog-filter-title"><div class="catalog-filter-sheet"><div class="catalog-filter-heading"><h2 id="catalog-filter-title">Фильтры и сортировка</h2><button class="catalog-filter-close" type="button" data-modal-close aria-label="Закрыть фильтры">×</button></div><div id="catalog-filter-mobile"></div></div></dialog>
<?php endif; ?>
<?php if($isLanding||!$categoryCards)require dirname(__DIR__).'/components/catalog-cta.php'; ?>
<?php require dirname(__DIR__).'/components/catalog-services.php'; ?>
<?php if(!empty($data['categoryDescription'])&&$result['page']===1&&$query->text===''&&$query->minimum===null&&$query->maximum===null): ?><section class="search__description" aria-labelledby="category-description-title"><h2 id="category-description-title">О категории</h2><p class="search__category-description"><?= $escape($data['categoryDescription']) ?></p></section><?php endif; ?>
<?php require dirname(__DIR__).'/components/seo-content.php'; ?>
<?php if(isset($data['siteUrl'])): $crumbItems=[];foreach($breadcrumbs as $i=>$c)$crumbItems[]=['@type'=>'ListItem','position'=>$i+1,'name'=>$c['name'],'item'=>$data['siteUrl']->absolute($c['path'])]; ?><script type="application/ld+json"><?= json_encode(['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>$crumbItems],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) ?></script><?php endif; ?>
</main>
<?php require dirname(__DIR__).'/components/site-footer.php'; ?>
<script type="module" src="/assets/js/catalog.js?v=ui1"></script>
</body></html>
