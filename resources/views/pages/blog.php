<?php
$post = $data['post'] ?? null;
$category = $data['category'];
$breadcrumbs = [
    ['name'=>'Главная', 'item'=>$data['homeUrl']],
    ['name'=>'Блог', 'item'=>$data['blogUrl']],
];
if ($category) $breadcrumbs[] = ['name'=>$category['name'], 'item'=>$data['categoryUrl']];
if ($post) $breadcrumbs[] = ['name'=>$post['h1'], 'item'=>$data['canonical']];
$breadcrumbItems = [];
foreach ($breadcrumbs as $index=>$breadcrumb) {
    $breadcrumbItems[] = ['@type'=>'ListItem', 'position'=>$index+1]+$breadcrumb;
}
$seo=\Denors\Seo\SeoMetadata::resolve($data,$data['canonical'],$data['title'],$post['description']??null);
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= $escape($seo['title']) ?></title>
    <link rel="canonical" href="<?= $escape($data['canonical']) ?>">
    <meta property="og:type" content="<?= $post ? 'article' : 'website' ?>">
    <meta property="og:title" content="<?= $escape($seo['title']) ?>">
    <meta property="og:url" content="<?= $escape($data['canonical']) ?>">
    <meta name="twitter:card" content="<?= $post ? 'summary_large_image' : 'summary' ?>">
    <meta name="twitter:title" content="<?= $escape($seo['title']) ?>">
    <?php if($seo['description']!==null): ?><meta name="description" content="<?= $escape($seo['description']) ?>"><meta property="og:description" content="<?= $escape($seo['description']) ?>"><meta name="twitter:description" content="<?= $escape($seo['description']) ?>"><?php endif; ?>
    <?php if ($post): ?>
    <meta property="article:published_time" content="<?= $escape($post['published_at']) ?>">
    <meta property="og:image" content="<?= $escape($data['imageUrl']) ?>">
    <meta name="twitter:image" content="<?= $escape($data['imageUrl']) ?>">
    <script type="application/ld+json"><?= json_encode(['@context'=>'https://schema.org','@type'=>'BlogPosting','headline'=>$post['h1'],'datePublished'=>$post['published_at'],'mainEntityOfPage'=>$data['canonical'],'url'=>$data['canonical'],'image'=>$data['imageUrl']], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) ?></script>
    <?php endif; ?>
    <script type="application/ld+json"><?= json_encode(['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>$breadcrumbItems], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) ?></script>
    <?php require dirname(__DIR__).'/components/site-styles.php'; ?>
    <link rel="stylesheet" href="/assets/css/blog.css?v=day14">
</head>
<body class="site-page">
<a class="skip-link" href="#main">К содержимому</a>
<?php require dirname(__DIR__).'/components/site-header.php'; ?>
<main class="container blog" id="main" tabindex="-1">
    <nav class="blog__breadcrumbs" aria-label="Хлебные крошки">
        <a href="/">Главная</a><span aria-hidden="true">/</span>
        <?php if ($category): ?><a href="/blog/">Блог</a><span aria-hidden="true">/</span><?php endif; ?>
        <?php if ($post): ?><a href="<?= $escape($category['path']) ?>"><?= $escape($category['name']) ?></a><span aria-hidden="true">/</span><?php endif; ?>
        <span aria-current="page"><?= $escape($data['heading']) ?></span>
    </nav>
    <h1 class="blog__heading"><?= $escape($data['heading']) ?></h1>
    <?php if(!$post&&($category['content_blocks']??[])): ?><div class="stack"><?php $data['contentBlocks']=$category['content_blocks'];$data['contentHeadingLevel']=2;require dirname(__DIR__).'/components/content-blocks.php'; ?></div><?php endif; ?>
    <?php if ($post): ?>
    <article class="blog__article stack" aria-label="<?= $escape($post['h1']) ?>">
        <p class="muted"><time datetime="<?= $escape($post['published_at']) ?>"><?= $escape(gmdate('d.m.Y', strtotime($post['published_at']))) ?></time></p>
        <img class="blog__cover" src="<?= $escape($post['image']) ?>" alt="<?= $escape($post['h1']) ?>" width="1024" height="1024" fetchpriority="high">
        <div class="blog__text stack">
        <?php foreach ($post['blocks'] as $block): ?>
            <?php if ($block['type']==='heading'): ?><h2><?= $escape($block['text']) ?></h2>
            <?php elseif ($block['type']==='paragraph'): ?><p><?= $escape($block['text']) ?></p>
            <?php else: ?>
                <<?= $block['type'] ?><?= $block['type']==='ol'?' start="'.(int)($block['start']??1).'"':'' ?>><?php foreach ($block['items'] as $item): ?><li><?= $escape($item) ?></li><?php endforeach; ?></<?= $block['type'] ?>>
            <?php endif; ?>
        <?php endforeach; ?>
        </div>
        <p><a href="<?= $escape($category['path']) ?>">Все статьи категории</a> · <a href="/blog/">Весь блог</a></p>
    </article>
    <?php else: ?>
    <nav class="blog__categories" aria-label="Категории блога">
        <a href="/blog/" <?= $category===null?'aria-current="page"':'' ?>>Все статьи</a>
        <?php foreach ($data['categories'] as $item): ?><a href="<?= $escape($item['path']) ?>" <?= ($category['slug']??null)===$item['slug']?'aria-current="page"':'' ?>><?= $escape($item['name']) ?></a><?php endforeach; ?>
    </nav>
    <div class="blog__grid">
        <?php foreach ($data['posts'] as $item): ?>
        <article class="blog__card stack">
            <a href="<?= $escape($item['path']) ?>" tabindex="-1" aria-hidden="true"><img src="<?= $escape($item['image']) ?>" alt="" width="1024" height="1024" loading="lazy"></a>
            <h2><a href="<?= $escape($item['path']) ?>"><?= $escape($item['h1']) ?></a></h2>
            <time class="muted" datetime="<?= $escape($item['published_at']) ?>"><?= $escape(gmdate('d.m.Y', strtotime($item['published_at']))) ?></time>
            <p><?= $escape($item['description']) ?></p>
        </article>
        <?php endforeach; ?>
    </div>
    <?php if ($data['totalPages']>1): ?>
    <nav class="blog__categories" aria-label="Страницы блога">
        <?php if ($data['currentPage']>1): ?><a href="<?= $escape($data['basePath'].($data['currentPage']===2?'':'?page='.($data['currentPage']-1))) ?>">Предыдущая</a><?php endif; ?>
        <span>Страница <?= $data['currentPage'] ?> из <?= $data['totalPages'] ?></span>
        <?php if ($data['currentPage']<$data['totalPages']): ?><a href="<?= $escape($data['basePath'].'?page='.($data['currentPage']+1)) ?>">Следующая</a><?php endif; ?>
    </nav>
    <?php endif; ?>
    <?php endif; ?>
<?php require dirname(__DIR__).'/components/seo-content.php'; ?>
</main>
<?php require dirname(__DIR__).'/components/site-footer.php'; ?>
</body>
</html>
