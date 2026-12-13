<?php $product=$item->product;$id=$item->sourceId; ?>
<li class="search__item catalog-product"><article>
<a class="catalog-product__image" href="<?= $escape($item->originalPath) ?>"><?php if($product->images): ?><img src="<?= $escape($product->images[0]) ?>" alt="<?= $escape($product->title) ?>" width="320" height="240" loading="lazy" decoding="async"><?php else: ?><span>Изображение не добавлено</span><?php endif; ?></a>
<?php if($product->stockStatus!==null): ?><p class="catalog-stock<?= $product->stockStatus==='instock'?' catalog-stock--available':'' ?>"><?= $escape(['instock'=>'В наличии','outofstock'=>'Нет в наличии','onbackorder'=>'Под заказ'][$product->stockStatus]) ?></p><?php endif; ?>
<h3><a href="<?= $escape($item->originalPath) ?>"><?= $escape($product->title) ?></a></h3>
<?php if($product->sku!==null&&$product->sku!==''): ?><p class="catalog-product__sku">Артикул: <?= $escape($product->sku) ?></p><?php endif; ?>
<?php if($product->specifications): ?><dl class="catalog-product__specs"><?php foreach(array_slice($product->specifications,0,2,true) as $name=>$spec): ?><div><dt><?= $escape($name) ?></dt><dd><?= $escape($spec) ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
<div class="catalog-product__bottom"><p class="search__price"><?= $escape($product->formattedPrice()??'Цена по запросу') ?></p>
<?php if($id!==null&&$product->stockStatus!=='outofstock'&&(($data['commerceEnabled']??false)||($data['estimatesEnabled']??false))): ?><form method="post" action="<?= ($data['commerceEnabled']??false)?'/cart/':'/estimate/' ?>" class="catalog-product__actions"><input type="hidden" name="csrf" value="<?= $escape($data['csrf']??$data['estimateCsrf']) ?>"><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= $id ?>"><input type="hidden" name="quantity" value="1">
<?php if($data['commerceEnabled']??false): ?><button class="button catalog-buy" type="submit" formaction="/cart/">Купить</button><?php endif; ?><?php if($data['estimatesEnabled']??false): ?><button class="button button--secondary" type="submit" formaction="/estimate/">В смету</button><?php endif; ?></form><?php endif; ?>
<a class="catalog-product__contact" href="#site-contacts">Связаться с менеджером</a></div>
</article></li>
