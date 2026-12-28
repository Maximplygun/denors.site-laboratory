<?php
$icons=[
    'edit'=>['Редактировать','M4 20l5-1L21 7l-4-4L5 15zM14 6l4 4'],
    'copy'=>['Копировать','M9 9h12v12H9zM15 6V3H3v12h3'],
    'view'=>['Просмотреть','M2 12Q12 -3 22 12Q12 27 2 12ZM15 12a3 3 0 1 1-6 0a3 3 0 1 1 6 0'],
    'archive'=>['Удалить в архив','M3 6h18M9 6V3h6v3M6 6l1 15h10l1-15M10 10v7m4-7v7'],
    'restore'=>['Восстановить','M4 4v6h6M4 10a8 8 0 1 1 1 7'],
];
$filters=array_filter(['q'=>$data['q'],'category'=>$data['key'],'exact'=>$data['exact']?'1':'','archive'=>$data['archive']?'1':''], 'strlen');
$money=static fn($amount)=>$amount===null?'':number_format((int)$amount/100,2,',',' ');
$names=array_column($data['categories'],'name','key');
?>
<link rel="stylesheet" href="/assets/css/admin-products.css?v=1">
<script type="module" src="/assets/js/admin-products.js?v=1"></script>
<form class="product-filter" action="/admin/products/" method="get">
    <label>Поиск<input id="catalog-query" name="q" maxlength="120" placeholder="Название, артикул, ID, производитель" value="<?= $escape($data['q']) ?>"></label>
    <label>Категория<select name="category"><option value="">Все категории</option>
    <?php foreach($data['options'] as $key=>$name): ?><option value="<?= $key ?>" <?= $data['key']===$key?'selected':'' ?>><?= $escape($name) ?></option><?php endforeach; ?>
    </select></label>
    <?php if ($data['archive']): ?><input type="hidden" name="archive" value="1"><?php endif; ?>
    <button>Найти</button>
    <?php if ($data['canWrite']): ?><a class="admin-button" href="/admin/products/?new=1">Добавить товар</a><?php endif; ?>
    <label class="content-check"><input type="checkbox" name="exact" value="1" <?= $data['exact']?'checked':'' ?>> Без дочерних категорий</label>
</form>
<p>Найдено: <?= (int)$data['total'] ?> · <a href="/admin/products/<?= $data['archive']?'':'?archive=1' ?>"><?= $data['archive']?'Все товары':'Архив' ?></a></p>
<div class="events product-list">
<table><thead><tr><th>Фото</th><th>Название и артикул</th><th>Категория</th><th>Цена, ₽</th><th>Наличие</th><th>Действия</th></tr></thead>
<tbody>
<?php foreach($data['products'] as $p):
    $id=(int)$p['source_id'];
    $url='/admin/products/?id='.$id;
    $editor=$p['editor']??[];
    $published=$editor['published']??true;
    $write=$data['canWrite']&&!$data['archive'];
    $photo=isset($editor['gallery'])?($editor['gallery'][0]['path']??null):($data['adminProductImages'][$id]??null);
    $primary=($editor['primary']??'') ?: ($p['categories'][0]??'');
?>
<tr>
<td><img src="<?= $escape($photo??'/assets/images/admin-product-placeholder.svg') ?>" alt="" width="50" height="50" loading="lazy"></td>
<td><a href="<?= $url ?>"><?= $escape($p['name']) ?></a><small><?= $escape($p['sku']?:'Без артикула') ?> · ID <?= $id ?><?= $published?'':($data['archive']?' · Архив':' · Черновик') ?></small></td>
<td><?= $escape($names[$primary]??'Без категории') ?></td>
<td>
<?php if ($write): ?>
<form class="price-inline" action="<?= $url ?>" method="post">
    <input type="hidden" name="operation" value="price">
    <input type="hidden" name="csrf" value="<?= $escape($data['csrf']) ?>">
    <input type="hidden" name="version" value="<?= (int)$p['version'] ?>">
    <input aria-label="Базовая цена товара <?= $id ?> в рублях" name="price" inputmode="decimal" maxlength="22" value="<?= $money($p['price_kopecks']) ?>" placeholder="Без цены">
    <button type="submit" disabled aria-label="Сохранить цену товара <?= $id ?>" title="Сохранить цену">Сохранить</button>
    <small role="status"><?= $p['manual']?'Изменено вручную':($p['native']?'Из карточки':'Из CSV') ?></small>
</form>
<?php else: ?><?= $money($p['price_kopecks'])?:'Без цены' ?><?php endif; ?>
<?php if(!empty($editor['sale'])): ?><small>По акции <?= $money($editor['sale']) ?> ₽</small><?php endif; ?>
</td>
<td><?= $escape(['instock'=>'В наличии','onbackorder'=>'Под заказ','outofstock'=>'Нет в наличии'][$p['stock_status']]) ?></td>
<td><form class="row-actions" method="post" action="<?= $url ?>">
<input type="hidden" name="csrf" value="<?= $escape($data['csrf']) ?>">
<input name="version" type="hidden" value="<?= (int)$p['version'] ?>">
<?php foreach ($data['archive']?['restore']:['edit','copy','view','archive'] as $action):
    [$label,$path]=$icons[$action];
    $link=($action==='edit' && $write)||($action==='view' && $published);
    $disabled=$action==='view'||!$data['canWrite'];
    $hint=$action==='view'&&!$published?'Нет публичной страницы':$label;
?>
<?php if ($link): ?><a href="<?= $escape($action==='edit'?$url:$p['original_path']) ?>" <?= $action==='view'?'target="_blank" rel="noopener"':'' ?>
<?php else: ?><button name="operation" value="<?= $action ?>" <?= $disabled?'disabled':'' ?>
<?php endif; ?> title="<?= $hint ?>" aria-label="<?= $hint ?> · <?= $id ?>">
<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $path ?>"/></svg>
<?= $link?'</a>':'</button>' ?>
<?php endforeach; ?>
</form></td></tr>
<?php endforeach; ?>
</tbody></table>
</div>
<nav aria-label="Страницы каталога"><?php for($p=1;$p<=$data['pages'];$p++): ?><a href="/admin/products/?<?= $escape(http_build_query($filters+['page'=>$p])) ?>" <?= $p===$data['page']?'aria-current="page"':'' ?>><?= $p ?></a><?php endfor; ?></nav>
