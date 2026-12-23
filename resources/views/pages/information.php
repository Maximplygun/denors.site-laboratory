<?php
$page = $data['page'] ?? null;
$siteUrl = $data['siteUrl'] ?? null;
if (!$page instanceof \Denors\Content\InformationPage || !$siteUrl instanceof \Denors\Support\SiteUrl) {
    throw new \InvalidArgumentException('Information page and site origin required.');
}
$canonical = $siteUrl->absolute($page->originalPath);
$seo=\Denors\Seo\SeoMetadata::resolve($data,$canonical,$page->title,$page->description);
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= $escape($seo['title']) ?></title>
    <link rel="canonical" href="<?= $escape($canonical) ?>">
    <?php if ($seo['description'] !== null): ?><meta name="description" content="<?= $escape($seo['description']) ?>"><?php endif; ?>
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= $escape($seo['title']) ?>">
    <meta property="og:url" content="<?= $escape($canonical) ?>">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="<?= $escape($seo['title']) ?>">
    <?php if ($seo['description'] !== null): ?>
    <meta property="og:description" content="<?= $escape($seo['description']) ?>">
    <meta name="twitter:description" content="<?= $escape($seo['description']) ?>">
    <?php endif; ?>
    <?php require dirname(__DIR__) . '/components/site-styles.php'; ?>
    <link rel="stylesheet" href="/assets/css/information.css?v=day13">
    <?php if($data['publishedReviews']??[]): ?><link rel="stylesheet" href="/assets/css/content-collections.css?v=day18"><?php endif; ?>
</head>
<body class="site-page">
    <a class="skip-link" href="#main">К содержимому</a>
    <?php require dirname(__DIR__) . '/components/site-header.php'; ?>
    <main class="container information" id="main" tabindex="-1">
        <nav class="information__breadcrumbs" aria-label="Хлебные крошки">
            <a href="/">Главная</a><span aria-hidden="true">/</span><span aria-current="page"><?= $escape($page->h1) ?></span>
        </nav>
        <article class="information__article">
            <header class="information__header stack">
                <h1><?= $escape($page->h1) ?></h1>
                <?php if ($page->lead !== null): ?><p class="information__lead"><?= $escape($page->lead) ?></p><?php endif; ?>
            </header>
            <?php if ($page->sections !== []): ?>
            <div class="information__layout<?= count($page->sections) > 1 ? ' information__layout--contents' : '' ?>">
                <?php if (count($page->sections) > 1): ?>
                <nav class="information__contents" aria-labelledby="information-contents-title">
                    <h2 id="information-contents-title">На этой странице</h2>
                    <ol>
                        <?php foreach ($page->sections as $index => $section): ?>
                        <li><a href="#information-section-<?= $index + 1 ?>"><?= $escape($section['heading']) ?></a></li>
                        <?php endforeach; ?>
                    </ol>
                </nav>
                <?php endif; ?>
                <div class="information__body">
                    <?php foreach ($page->sections as $index => $section): ?>
                    <section class="information__section stack" id="information-section-<?= $index + 1 ?>" aria-labelledby="information-heading-<?= $index + 1 ?>" tabindex="-1">
                        <h2 id="information-heading-<?= $index + 1 ?>"><?= $escape($section['heading']) ?></h2>
                        <?php foreach ($section['paragraphs'] ?? [] as $paragraph): ?><p><?= $escape($paragraph) ?></p><?php endforeach; ?>
                        <?php if (!empty($section['bullets'])): ?>
                        <ul><?php foreach ($section['bullets'] as $bullet): ?><li><?= $escape($bullet) ?></li><?php endforeach; ?></ul>
                        <?php endif; ?>
                    </section>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            <?php if($data['publishedReviews']??[]): ?><section class="information__section stack" aria-labelledby="published-reviews-title"><h2 id="published-reviews-title">Отзывы клиентов</h2><?php $data['contentItems']=$data['publishedReviews'];$data['collectionKind']='review';require dirname(__DIR__).'/components/content-collection.php'; ?></section><?php endif; ?>
            <?php if ($page->originalPath === '/contacts/'): ?>
            <a class="button" href="#site-contacts" data-consultation="consultation">Получить консультацию</a>
            <?php endif; ?>
        </article>
    <?php require dirname(__DIR__).'/components/seo-content.php'; ?>
</main>
    <?php require dirname(__DIR__) . '/components/site-footer.php'; ?>
</body>
</html>
