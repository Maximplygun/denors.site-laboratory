<?php
use Denors\Content\{ContentBlocks,ServiceCatalog};

$item = $data['servicePage'];
$root = $data['servicePages'][ServiceCatalog::ROOT];
$isRoot = $item['slug']==='';
$siteUrl = $data['siteUrl'];
$canonical = $siteUrl->absolute($item['path']);
$seo = \Denors\Seo\SeoMetadata::resolve($data,$canonical,$item['title'],$item['lead']);
$crumbs = ['/'=>'Главная', ServiceCatalog::ROOT=>$root['title'], $item['path']=>$item['title']];
$schema = ['@context'=>'https://schema.org','@type'=>$isRoot?'CollectionPage':'WebPage',
    'name'=>$seo['title'],'url'=>$canonical,'breadcrumb'=>['@type'=>'BreadcrumbList','itemListElement'=>[]]];
foreach ($crumbs as $path=>$name) {
    $schema['breadcrumb']['itemListElement'][] = ['@type'=>'ListItem',
        'position'=>count($schema['breadcrumb']['itemListElement'])+1,'name'=>$name,'item'=>$siteUrl->absolute($path)];
}
?>
<!doctype html>
<html lang="ru">
<head>
    <?php require dirname(__DIR__).'/components/information-head.php'; ?>
    <link rel="stylesheet" href="/assets/css/services.css?v=1">
    <script type="application/ld+json"><?= json_encode($schema,JSON_HEX_TAG|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR) ?></script>
</head>
<body class="site-page">
<a class="skip-link" href="#main">К содержимому</a>
<?php require dirname(__DIR__).'/components/site-header.php'; ?>
<main class="container information services" id="main" tabindex="-1">
    <nav class="information__breadcrumbs" aria-label="Хлебные крошки">
        <?php foreach ($crumbs as $path=>$name): ?>
            <?php if ($path===$item['path']): ?><span aria-current="page"><?= $escape($name) ?></span>
            <?php else: ?><a href="<?= $escape($path) ?>"><?= $escape($name) ?></a><span aria-hidden="true">/</span><?php endif; ?>
        <?php endforeach; ?>
    </nav>
    <header class="information__header stack">
        <h1><?= $escape($item['h1']) ?></h1>
        <p class="information__lead"><?= $escape($item['lead']) ?></p>
        <?php if ($item['image']): ?><img src="<?= $escape($item['image']) ?>" alt=""><?php endif; ?>
    </header>
    <?php if ($item['body_text']!==''): ?>
    <div class="information__body stack">
        <?php $data['contentBlocks']=ContentBlocks::parse($item['body_text']); require dirname(__DIR__).'/components/content-blocks.php'; ?>
    </div>
    <?php endif; ?>
    <?php if ($isRoot) require dirname(__DIR__).'/components/service-grid.php'; ?>
    <div class="service-actions">
        <a class="button" href="#site-contacts" data-consultation="<?= $isRoot?'consultation':'service_question' ?>"
           data-service="<?= $escape($item['slug']) ?>" data-service-name="<?= $escape($item['title']) ?>">Получить консультацию</a>
        <?php if ($data['estimatesEnabled']): ?><a class="button button--secondary" href="/estimate/">Рассчитать смету</a><?php endif; ?>
    </div>
    <?php if (!$isRoot): ?>
    <h2>Другие услуги</h2>
    <?php require dirname(__DIR__).'/components/service-grid.php'; endif; ?>
    <?php require dirname(__DIR__).'/components/seo-content.php'; ?>
</main>
<?php require dirname(__DIR__).'/components/site-footer.php'; ?>
</body>
</html>
