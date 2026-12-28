<?php
$product = $data['product'] ?? null;
if (!$product instanceof \Denors\Catalog\ProductDetails) {
    throw new \InvalidArgumentException('Product presentation is required.');
}
$previews=array_map(\Denors\Catalog\ProductPreview::url(...),$product->images);
$options = $data['productOptions'] ?? \Denors\Admin\ContactSettings::PRODUCT_DEFAULTS;
$category = $data['category'] ?? null;
$canEstimate = $data['estimatesEnabled'] ?? false;
$crumbs=['/'=>'Главная'];
if ($data['catalogEnabled']??false) $crumbs['/shop/']='Каталог';
foreach ($data['ancestors']??[] as $ancestor) if ($ancestor['original_path']) $crumbs[$ancestor['original_path']]=$ancestor['name'];
if ($category) $crumbs[$category['original_path']]=$category['name'];
$current=parse_url($data['canonical']??'',PHP_URL_PATH)?:'';
$crumbs[$current]=$product->title;
$seo=\Denors\Seo\ProductSeo::build($data,$crumbs);
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="<?= $data['productRobots']??'noindex, nofollow' ?>">
    <link rel="icon" href="/assets/images/denors-icon.svg" type="image/svg+xml">
    <?php if ($product->images): ?><link rel="preload" as="image" href="<?= $escape($previews[0]??$product->images[0]) ?>" fetchpriority="high"><?php endif; ?>
    <title><?= $escape($seo['title']) ?></title>
    <?php if (!empty($data['canonical'])): ?><link rel="canonical" href="<?= $escape($data['canonical']) ?>"><?php endif; ?>
    <?php if ($seo['description'] !== null): ?><meta name="description" content="<?= $escape($seo['description']) ?>"><?php endif; ?>
    <?php if (!empty($data['canonical'])): ?>
    <?php foreach($seo['social'] as $key=>$value): ?>
    <meta <?= str_starts_with($key,'og:')?'property':'name' ?>="<?= $key ?>" content="<?= $escape($value) ?>">
    <?php endforeach; ?>
    <script type="application/ld+json"><?= json_encode($seo['schema'],JSON_HEX_TAG|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR) ?></script>
    <?php endif; ?>
    <?php require dirname(__DIR__) . '/components/site-styles.php'; ?>
    <?php if (!empty($data['related']) || !empty($data['accessories']) || !empty($data['compatible'])): ?><link rel="stylesheet" href="/assets/css/search.css?v=product1"><?php endif; ?>
    <link rel="stylesheet" href="/assets/css/product.css?v=editor1">
    <script type="module" src="/assets/js/product.js?v=editor1"></script>
</head>
<body class="site-page">
    <a class="skip-link" href="#main">К содержимому</a>
    <?php require dirname(__DIR__) . '/components/site-header.php'; ?>
    <main class="container product" id="main" tabindex="-1">
        <nav class="product__breadcrumbs" aria-label="Хлебные крошки">
        <?php foreach($crumbs as $path=>$name): ?>
            <?php if($path===$current): ?><span aria-current="page"><?= $escape($name) ?></span>
            <?php else: ?><a href="<?= $escape($path) ?>"><?= $escape($name) ?></a> / <?php endif; ?>
        <?php endforeach; ?>
        </nav>
        <div class="product__overview">
            <div class="product__summary stack">
                <p class="eyebrow muted"><?= $escape($category['name'] ?? 'Оборудование') ?></p>
                <h1><?= $escape($product->h1 ?? $product->title) ?></h1>
                <?php if ($product->manufacturer!==null): ?><p>Производитель: <?= $escape($product->manufacturer) ?></p><?php endif; ?>
                <?php if ($product->stockStatus !== null): ?><p class="product-stock product-stock--<?= $escape($product->stockStatus) ?>"><?= $escape(['instock'=>'В наличии','outofstock'=>'Нет в наличии','onbackorder'=>'Под заказ'][$product->stockStatus]) ?></p><?php endif; ?>
                <?php if ($product->sku !== null && $product->sku !== ''): ?><p class="muted">Артикул: <?= $escape($product->sku) ?></p><?php endif; ?>
            </div>
            <div class="product-media">
                <?php if ($product->images !== []): ?>
                    <div class="product__gallery" tabindex="0" role="region" aria-label="Изображения товара. Прокрутка по горизонтали">
                        <?php foreach ($product->images as $index => $image): ?>
                            <figure class="product__photo"><img src="<?= $escape($image) ?>" <?php if (!empty($previews[$index])): ?>srcset="<?= $escape($previews[$index]) ?> 1x"<?php endif; ?> alt="<?= $escape(($product->editor['gallery'][$index]['alt']??$product->editor['alts'][$index]??'') ?: $product->title . ' — изображение ' . ($index + 1)) ?>" width="640" height="640" <?= $index > 0 ? 'loading="lazy"' : 'fetchpriority="high"' ?>></figure>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="product-zoom" hidden aria-label="Увеличить изображение">⤢</button>
                    <?php if (count($product->images)>1): ?>
                    <div class="product-thumbs" hidden>
                        <?php foreach ($product->images as $index=>$image): ?>
                        <button type="button" aria-label="Фото <?= $index+1 ?>" aria-pressed="<?= $index===0?'true':'false' ?>"><img width="64" height="64" loading="lazy" src="<?= $escape($image) ?>" <?php if (!empty($previews[$index])): ?>srcset="<?= $escape($previews[$index]) ?> 1x"<?php endif; ?> alt=""></button>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <dialog class="product-viewer" aria-label="Просмотр изображений">
                        <button type="button" data-modal-close aria-label="Закрыть" autofocus>×</button>
                        <img alt="">
                        <?php if (count($product->images)>1): ?>
                        <button type="button" data-direction="-1" aria-label="Предыдущее фото">←</button>
                        <button type="button" data-direction="1" aria-label="Следующее фото">→</button>
                        <?php endif; ?>
                    </dialog>
                <?php else: ?>
                    <div class="product__image-empty">Изображение не добавлено</div>
                <?php endif; ?>
            </div>
            <div class="product__purchase stack">
                    <?php if ($product->formattedPrice() !== null): ?><?php if (!empty($product->editor['regular_price'])): ?><del><?= $escape(\Denors\Support\Money::format($product->editor['regular_price'])) ?></del><?php endif; ?><p class="product__price"><?= $escape($product->formattedPrice()) ?></p><?php endif; ?>

                    <?php if (((($data['commerceEnabled']??false)&&$product->priceKopecks>0)||($data['estimatesEnabled']??false)) && $product->stockStatus!=='outofstock'): ?>
                    <form method="post" action="<?= (($data['commerceEnabled']??false)&&$product->priceKopecks>0)?'/cart/':'/estimate/' ?>" class="product-order">
                        <input type="hidden" name="quantity_source" value="product">
                        <input type="hidden" name="csrf" value="<?= $escape($data['csrf']??$data['estimateCsrf']) ?>"><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= (int)$data['productId'] ?>">
                        <div class="product-quantity"><label for="product-quantity">Количество</label>
                        <div><button type="button" data-quantity="-1" aria-label="Уменьшить количество" hidden>−</button><input class="field__control" id="product-quantity" type="number" inputmode="numeric" step="1" name="quantity" value="1" min="1" max="99" required><button type="button" data-quantity="1" aria-label="Увеличить количество" hidden>+</button></div></div>
                        <?php if (($data['commerceEnabled']??false)&&$product->priceKopecks>0): ?><button class="button" type="submit" formaction="/cart/"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 4h3l3 12h11l2-9H6M8 20h2m7 0h2"/></svg>Купить</button><?php endif; ?>
                        <?php if ($data['estimatesEnabled']??false): ?><button class="button button--secondary" type="submit" formaction="/estimate/"><svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><use href="/assets/images/home-icons.svg#calc"/></svg>Рассчитать смету</button><?php endif; ?>
                    </form>
                    <?php endif; ?>
                    <p role="status" class="product-feedback"></p>
                    <a class="product-consult" data-consultation="product_question" data-inquiry-product="<?= (int)($data['productId']??0) ?>" data-inquiry-name="<?= $escape($data['product']->title) ?>" href="#site-contacts"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M3 15V11a9 9 0 0 1 18 0v6c0 3-3 4-8 4M3 11h4v7H3zM21 11h-4v7h4"/></svg><?= $product->priceKopecks>0?'Нужна консультация?':'Уточнить цену' ?></a>
                    <?php if ($product->specifications): ?><p class="muted"><?= $escape(implode(' · ',array_slice($product->specifications,0,3))) ?></p><?php endif; ?>

            </div>
        </div>
        <div class="product-info<?= $options['show_help']?'':' product-info--wide' ?>"><div>
        <section class="product__section stack" id="product-description" aria-labelledby="product-description-title" tabindex="-1">
            <h2 id="product-description-title">Описание</h2>
            <?php if (!empty($product->editor['html'])): ?>
            <div class="product-rich"><?= \Denors\Catalog\ProductHtml::clean($product->editor['html']) ?></div>
            <?php else: ?>
            <p class="product__description"><?= $escape(trim($product->description) !== '' ? $product->description : 'Описание пока не добавлено.') ?></p>
            <?php endif; ?>
        </section>
        <?php if ($product->specifications !== []): ?>
            <section class="product__section stack" id="product-specifications" aria-labelledby="product-specifications-title" tabindex="-1">
                <h2 id="product-specifications-title">Технические характеристики</h2>
                <table class="product__specifications"><tbody>
                <?php foreach ($product->specifications as $name=>$value): ?>
                    <tr><th scope="row"><?= $escape($name) ?></th><td><?= $escape($value) ?></td></tr>
                <?php endforeach; ?>
                </tbody></table>
            </section>
        <?php endif; ?>
    <?php require dirname(__DIR__).'/components/seo-content.php'; ?>
        </div>
        <?php if ($options['show_help']): ?>
        <aside class="product-help stack">
            <svg width="36" height="36" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><use href="/assets/images/home-icons.svg#calc"/></svg>
            <h2><?= $escape($options['help_title']) ?></h2>
            <p><?= $escape($options['help_text']) ?></p>
            <ul><li>Подбор оборудования под задачу</li><li>Расчёт комплекта и услуг</li><li>Консультация по монтажу и совместимости</li></ul>
            <?php if ($canEstimate): ?><a class="button" href="/estimate/">Рассчитать смету</a><?php endif; ?>
            <a data-consultation="product_question" data-inquiry-product="<?= (int)($data['productId']??0) ?>" data-inquiry-name="<?= $escape($data['product']->title) ?>" href="#site-contacts"><?= $escape($options['contact_label']) ?></a>
            <div class="product-channels">
            <?php foreach (($data['contactChannels'] ?? \Denors\Support\ContactChannels::defaults())->channels as $channel):
                $phone = str_starts_with($channel['href'],'tel:');
                if (!$phone && !in_array($channel['label'],['Telegram','MAX','ВКонтакте'],true)) continue; ?>
                <a href="<?= $escape($channel['href']) ?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="<?= $phone?'M3 3h5l2 5-3 2q2 5 7 7l2-3 5 2v5Q4 20 3 3Z':'M3 4h18v13H9l-6 4Z' ?>"/></svg><?= $escape($channel['label']) ?></a>
            <?php endforeach; ?>
            </div>
        </aside>
        <?php endif; ?>
        </div>
        <?php foreach (['related'=>'Вам может подойти','accessories'=>'Аксессуары','compatible'=>'Совместимое оборудование'] as $group=>$heading):
            if (empty($data[$group])) continue; ?>
        <section class="product-related"><h2><?= $heading ?></h2>
            <ul><?php foreach ($data[$group] as $item) require dirname(__DIR__).'/components/catalog-product-card.php'; ?></ul>
        </section>
        <?php endforeach; ?>
        <?php if ($options['show_banner']): ?>
        <section class="product-banner">
            <div><h2><?= $escape($options['banner_title']) ?></h2><p><?= $escape($options['banner_text']) ?></p></div>
            <?php if ($canEstimate): ?><a class="button estimate-action" href="/estimate/"><?= $escape($options['estimate_label']) ?></a><?php endif; ?>
            <a class="button" data-consultation="product_question" data-inquiry-product="<?= (int)($data['productId']??0) ?>" data-inquiry-name="<?= $escape($data['product']->title) ?>" href="#site-contacts"><?= $escape($options['contact_label']) ?></a>
        </section>
        <?php endif; ?>
    </main>
    <?php require dirname(__DIR__) . '/components/site-footer.php'; ?>
</body>
</html>
