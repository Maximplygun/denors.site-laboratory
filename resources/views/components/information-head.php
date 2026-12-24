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
