<?php
$metric=$data['categoryMetrics'][$category['key']]??['count'=>null,'image'=>$category['image_path']??null];
$href=\Denors\Catalog\CategoryLink::href($category);$children=($data['categoryTree']??new \Denors\Catalog\CategoryTree($data['categories']))->children($category['key']);
?>
<li class="catalog-category"><article><h3><a class="catalog-category__main" href="<?= $escape($href) ?>"><?= $escape($category['name']) ?></a></h3>
<?php if($metric['count']!==null): ?><p class="catalog-category__count"><?= \Denors\Catalog\CategoryTree::quantity($metric['count']) ?></p><?php endif; ?>
<div class="catalog-category__visual"><?php if($metric['image']): ?><img <?php if ($previewUrl=\Denors\Catalog\ProductPreview::url($metric['image'])): ?>srcset="<?= $escape($previewUrl) ?> 1x"<?php endif; ?> src="<?= $escape($metric['image']) ?>" alt="<?= $escape(($category['alt']??'')?:$category['name']) ?>" width="360" height="240" loading="<?= $isLanding && $categoryIndex<4?'eager':'lazy' ?>" decoding="async"><?php else: ?><svg width="80" height="80" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M24 4 42 11V23Q42 35 24 44Q6 35 6 23V11Z M16 23l6 6 11-12"/></svg><?php endif; ?></div>
<?php if(!empty($category['intro'])): ?><p class="catalog-summary"><?= $escape($category['intro']) ?></p><?php endif; ?>
<?php if($children): ?><ul class="catalog-category__links"><?php foreach(array_slice($children,0,4) as $child): ?><li><a href="<?= $escape(\Denors\Catalog\CategoryLink::href($child)) ?>"><svg width="14" height="14" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="m6 3 5 5-5 5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg><?= $escape($child['name']) ?></a></li><?php endforeach; ?></ul><?php endif; ?>
<span class="catalog-category__more" aria-hidden="true"><?= $children?'Все подразделы':'Перейти в раздел' ?> <span><svg width="18" height="18" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M2 10h15m-6-6 6 6-6 6"/></svg></span></span>
</article></li>
