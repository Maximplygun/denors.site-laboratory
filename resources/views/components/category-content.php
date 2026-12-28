<?php
$html=$data['categoryHtml']??'';
$heading=$selectedCategory['body_heading']??'';
$illustration=$selectedCategory['body_image']??null;
if ($illustration===($data['categoryImage']??null)) $illustration=null;
if ($html!=='' || !empty($seo['body_text'])): ?>
<section class="search__description<?= $illustration?' category-split':'' ?>" aria-label="<?= $escape($selectedCategory['name']) ?>">
    <div>
        <?php if ($heading!=='' || !str_starts_with($html,'<h2>')): ?>
        <h2 id="category-description-title"><?= $escape($heading ?: $selectedCategory['name']) ?></h2>
        <?php endif; ?>
        <div class="search__category-description"><?= $html ?></div>
        <?php require __DIR__.'/seo-content.php'; ?>
    </div>
    <?php if($illustration): ?><div class="category-media"><img src="<?= $escape($illustration) ?>" width="480" height="320" alt="<?= $escape($selectedCategory['body_alt']??'') ?>" loading="lazy"></div><?php endif; ?>
</section>
<?php endif; ?>
