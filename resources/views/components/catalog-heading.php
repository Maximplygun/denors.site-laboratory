<?php
$image=$data['categoryImage']??null;
$intro=$selectedCategory
    ? (($selectedCategory['intro']??'') ?: ($data['seoDescription']??''))
    : 'Оборудование для видеонаблюдения, охранной и пожарной сигнализации, контроля доступа и домофонии. Подберём комплект, рассчитаем стоимость монтажа и обслуживания.';
?>
<div class="catalog-heading<?= $selectedCategory?' category-hero':'' ?><?= $image?' category-split':'' ?>">
    <div>
        <h1><?= $escape($data['heading']??'Поиск оборудования') ?></h1>
        <?php if ($intro): ?><p class="catalog-intro"><?= $escape($intro) ?></p><?php endif; ?>
    </div>
    <?php if ($image): ?>
    <div class="category-media">
        <img class="search__category-image" <?php if ($previewUrl=\Denors\Catalog\ProductPreview::url($image)): ?>srcset="<?= $escape($previewUrl) ?> 1x"<?php endif; ?> src="<?= $escape($image) ?>" alt="<?= $escape(($selectedCategory['alt']??'') ?: $selectedCategory['name']) ?>" width="540" height="320" fetchpriority="high">
    </div>
    <?php endif; ?>
</div>
