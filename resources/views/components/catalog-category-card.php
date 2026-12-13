<?php
$metric=$data['categoryMetrics'][$category['key']]??['count'=>null,'image'=>$category['image_path']??null,'representative'=>false];
$href=\Denors\Catalog\CategoryLink::href($category);$children=($data['categoryTree']??new \Denors\Catalog\CategoryTree($data['categories']))->children($category['key']);
?>
<li class="catalog-category"><article><h3><a class="catalog-category__main" href="<?= $escape($href) ?>"><?= $escape($category['name']) ?></a></h3>
<?php if($metric['count']!==null): ?><p class="catalog-category__count"><?= (int)$metric['count'] ?> товаров</p><?php endif; ?>
<div class="catalog-category__visual"><?php if($metric['image']): ?><img src="<?= $escape($metric['image']) ?>" alt="<?= $escape($category['name']) ?>" width="360" height="240" loading="<?= $categoryIndex<4?'eager':'lazy' ?>" decoding="async"><?php else: ?><span>Изображение не добавлено</span><?php endif; ?></div>
<?php if($children): ?><ul class="catalog-category__links"><?php foreach(array_slice($children,0,4) as $child): ?><li><a href="<?= $escape(\Denors\Catalog\CategoryLink::href($child)) ?>"><?= $escape($child['name']) ?></a></li><?php endforeach; ?></ul><?php endif; ?>
<span class="catalog-category__more" aria-hidden="true"><?= $children?'Все подразделы':'Перейти в раздел' ?> <span>↗</span></span>
</article></li>
