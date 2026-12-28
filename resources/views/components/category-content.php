<?php
$copy=trim($data['categoryDescription']??'');
$html=$selectedCategory['body_html']??'';
$illustration=$selectedCategory['body_image']??null;
if ($illustration===($data['categoryImage']??null)) $illustration=null;
if ($copy!=='' || $html!=='' || !empty($seo['body_text'])): ?>
<section class="search__description<?= $illustration?' category-split':'' ?>" aria-labelledby="category-description-title">
    <div>
        <h2 id="category-description-title"><?= $escape(($selectedCategory['body_heading']??'') ?: $selectedCategory['name']) ?></h2>
        <?php if($html): ?>
            <?= \Denors\Catalog\ProductHtml::clean($html) ?>
        <?php else: foreach(preg_split('/\R+/u',$copy,-1,PREG_SPLIT_NO_EMPTY) as $paragraph): ?>
            <p class="search__category-description"><?= $escape($paragraph) ?></p>
        <?php endforeach; endif; ?>
        <?php require __DIR__.'/seo-content.php'; ?>
    </div>
    <?php if($illustration): ?><div class="category-media"><img src="<?= $escape($illustration) ?>" width="480" height="320" alt="<?= $escape($selectedCategory['body_alt']??'') ?>" loading="lazy"></div><?php endif; ?>
</section>
<?php endif; ?>
