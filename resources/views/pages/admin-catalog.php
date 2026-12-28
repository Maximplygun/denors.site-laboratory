<?php
$section=$data['section'];$row=$data['row']??null;$posted=$data['values']??null;$values=$posted??($row??[]);$errors=$data['errors']??[];
$value=static fn(string $key):string=>is_scalar($values[$key]??null)?(string)$values[$key]:'';
$errorAttr=static fn(string $key):string=>isset($errors[$key])?' aria-invalid="true" aria-describedby="catalog-error-'.$key.'"':'';
$errorText=static fn(string $key):string=>isset($errors[$key])?'<p class="error" id="catalog-error-'.$key.'">'.$escape($errors[$key]).'</p>':'';
$labels=['name'=>'Название','sku'=>'Артикул','h1'=>'H1','price'=>'Цена','stock_status'=>'Наличие','categories'=>'Категории','manufacturer_id'=>'Производитель','description_text'=>'Описание','specifications_text'=>'Характеристики','parent_key'=>'Родитель','version'=>'Версия формы'];
$titles=['products'=>'Товары','categories'=>'Категории','manufacturers'=>'Производители'];
?>
<h1><?= $escape($titles[$section]) ?></h1>
<?php if($data['denied']??false): ?><p role="alert">Доступ запрещён.</p><?php endif; ?>
<?php if($data['error']??null): ?><div class="error" role="alert" tabindex="-1" autofocus><p><?= $escape($data['error']) ?></p><?php foreach($errors as $label=>$message): ?><p><?= $escape(($labels[$label]??$label).': '.$message) ?></p><?php endforeach; ?></div><?php endif; ?>
<?php if(!($data['denied']??false)&&(!isset($data['error'])||isset($data['manufacturers']))): ?>
<p>Правки сохраняются отдельно от CSV-импорта. Source ID и URL неизменны. <?= $data['canWrite']?'Сохраняются только отличия от импорта.':'У вашей роли только просмотр.' ?></p>
<?php if ($data['saved']??false): ?><p role="status">Изменения сохранены.</p><?php endif; ?>
<?php if ($data['attributesPage']??false): require dirname(__DIR__).'/components/admin-attributes.php'; ?>
<?php elseif($section==='products'&&$row===null): ?>
<p><?php if ($data['canWrite']): ?><a href="/admin/products/?new=1">Добавить товар</a> · <?php endif; ?><a href="/admin/products/?attributes=1">Атрибуты</a></p>
<form action="/admin/products/" method="get"><label for="catalog-query">Название, артикул, ID или производитель</label><input id="catalog-query" name="q" maxlength="120" value="<?= $escape($data['q']) ?>"><button>Найти</button></form><p>Найдено: <?= (int)$data['total'] ?></p>
<div class="events"><table><caption>Товары, страница <?= (int)$data['page'] ?> из <?= (int)$data['pages'] ?></caption><thead><tr><th>ID / артикул</th><th>Товар</th><th>Цена</th></tr></thead><tbody><?php foreach($data['products'] as $p): ?><tr><td><?= (int)$p['source_id'] ?><br><?= $escape($p['sku']) ?></td><td><div class="admin-product-cell"><img src="<?= $escape($data['adminProductImages'][$p['source_id']]??'/assets/images/admin-product-placeholder.svg') ?>" alt="" width="44" height="44" loading="lazy"><a href="/admin/products/?id=<?= (int)$p['source_id'] ?>"><?= $escape($p['name']) ?></a></div></td><td><?= $p['price_kopecks']===null?'Без цены':$escape(\Denors\Commerce\Cart::money((int)$p['price_kopecks'])) ?></td></tr><?php endforeach; ?></tbody></table></div>
<nav aria-label="Страницы каталога"><?php for($p=1;$p<=$data['pages'];$p++): ?><a href="/admin/products/?<?= $escape(http_build_query(['q'=>$data['q'],'page'=>$p])) ?>" <?= $p===$data['page']?'aria-current="page"':'' ?>><?= $p ?></a><?php endfor; ?></nav>
<?php elseif($section==='categories'&&$row===null): ?>
<div class="events"><table><caption>Категории и подкатегории</caption><thead><tr><th>Категория</th><th>Родитель</th><th>URL</th></tr></thead><tbody><?php $names=array_column($data['categories'],'name','key'); foreach($data['categories'] as $category): ?><tr><td><a href="/admin/categories/?id=<?= $escape($category['key']) ?>"><?= $escape($category['name']) ?></a></td><td><?= $escape($names[$category['parent_key']]??'—') ?></td><td><?= $escape($category['original_path']??'Не задан импортом') ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php elseif($section==='manufacturers'): ?>
<p>Добавляйте только подтверждённых производителей. Справочник не заполняется догадками по названию товара.</p>
<?php if(!$data['manufacturers']): ?><p>Производители пока не добавлены.</p><?php endif; ?>
<?php foreach([...$data['manufacturers'],['id'=>'','name'=>'','version'=>0]] as $maker): ?>
<?php if($maker['id']===''&&!$data['canWrite'])continue; if($posted!==null&&($posted['id']??'')===(string)$maker['id'])$maker=array_replace($maker,array_intersect_key($posted,$maker)); ?>
<form action="/admin/manufacturers/" method="post"><input type="hidden" name="csrf" value="<?= $escape($data['csrf']) ?>"><input type="hidden" name="version" value="<?= (int)$maker['version'] ?>"><input type="hidden" name="id" value="<?= $escape((string)$maker['id']) ?>"><label for="manufacturer-<?= $maker['id']!==''?(int)$maker['id']:'new' ?>"><?= $maker['id']===''?'Новый производитель':'Название производителя' ?></label><input id="manufacturer-<?= $maker['id']!==''?(int)$maker['id']:'new' ?>" name="name" maxlength="160" required value="<?= $escape(is_string($maker['name'])?$maker['name']:'') ?>" <?= $data['canWrite']?'':'readonly' ?>><?php if($data['canWrite']): ?><button><?= $maker['id']===''?'Добавить':'Сохранить' ?></button><?php endif; ?></form>
<?php endforeach; ?>
<?php elseif($row!==null): ?>
<p><strong>URL:</strong> <?= $escape($row['original_path']??'Не задан импортом') ?> <a href="/admin/<?= $section ?>/?id=<?= $escape((string)($row['source_id']??$row['key'])) ?>">Открыть актуальные данные</a></p>
<?php if($section==='products'): ?><p>Source ID: <?= (int)$row['source_id'] ?> · SEO Title: <?= $escape($row['seo_title']) ?></p><?php endif; ?>
<details><summary>Исходные значения CSV — для сравнения и возврата к импорту</summary><dl class="catalog-source"><?php foreach($row['imported'] as $key=>$original): if($key==='price_kopecks')$original=$original===null?'':intdiv((int)$original,100).'.'.str_pad((string)((int)$original%100),2,'0',STR_PAD_LEFT); ?><dt><?= $escape($labels[$key]??($key==='price_kopecks'?'Цена, ₽':$key)) ?></dt><dd><?= $escape($original===null||$original===''?'Не заполнено':(string)$original) ?></dd><?php endforeach; ?></dl></details>
<form class="catalog-form" enctype="multipart/form-data" action="/admin/<?= $section ?>/?<?= ($data['newProduct']??false)?'new=1':'id='.$escape((string)($row['source_id']??$row['key'])) ?>" method="post"><input type="hidden" name="csrf" value="<?= $escape($data['csrf']) ?>"><input type="hidden" name="version" value="<?= $escape($value('version')) ?>"><fieldset <?= $data['canWrite']?'':'disabled' ?>><legend>Данные <?= $section==='products'?'товара':'категории' ?></legend>
<?php if ($section==='products'): ?>
<link rel="stylesheet" href="/assets/css/product-editor.css?v=1">
<script type="module" src="/assets/js/product-editor.js?v=1"></script>
<input type="hidden" name="editor_form" value="1">
<nav class="editor-tabs" aria-label="Редактирование товара"></nav>
<section data-panel="Основное">
<?php endif; ?>
<?php foreach($section==='products'?['name'=>'Название','sku'=>'Артикул','h1'=>'H1']:['name'=>'Название'] as $key=>$label): ?><label for="catalog-<?= $key ?>"><?= $label ?></label><input id="catalog-<?= $key ?>" name="<?= $key ?>" maxlength="255" value="<?= $escape($value($key)) ?>" <?= $key==='name'?'required':'' ?><?= $errorAttr($key) ?>><?= $errorText($key) ?><?php endforeach; ?>
<?php if ($section!=='products'): ?><label for="catalog-description">Описание</label><textarea id="catalog-description" name="description_text"><?= $escape($value("description_text")) ?></textarea><?php endif; ?>
<?php if($section==='products'): ?>
<?php $price=$posted!==null?$value('price'):($row['price_kopecks']===null?'':intdiv((int)$row['price_kopecks'],100).'.'.str_pad((string)((int)$row['price_kopecks']%100),2,'0',STR_PAD_LEFT)); ?>
<label for="catalog-price">Цена, ₽ — пусто или 0: не показывать цену</label><input id="catalog-price" name="price" inputmode="decimal" maxlength="32" value="<?= $escape($price) ?>"<?= $errorAttr('price') ?>><?= $errorText('price') ?>
<label for="catalog-stock">Наличие</label><select id="catalog-stock" name="stock_status"<?= $errorAttr('stock_status') ?>><?php foreach(['instock'=>'В наличии','outofstock'=>'Нет в наличии','onbackorder'=>'Под заказ'] as $key=>$label): ?><option value="<?= $key ?>" <?= $value('stock_status')===$key?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select><?= $errorText('stock_status') ?>
<label for="catalog-manufacturer">Производитель</label><select id="catalog-manufacturer" name="manufacturer_id"<?= $errorAttr('manufacturer_id') ?>><option value="">Не указан</option><?php foreach($data['manufacturers'] as $maker): ?><option value="<?= (int)$maker['id'] ?>" <?= $value('manufacturer_id')===(string)$maker['id']?'selected':'' ?>><?= $escape(is_string($maker['name'])?$maker['name']:'') ?></option><?php endforeach; ?></select><?= $errorText('manufacturer_id') ?>
<fieldset class="catalog-memberships"<?= $errorAttr('categories') ?>><legend>Категории и подкатегории</legend><?php $selected=is_array($values['categories']??null)?$values['categories']:[]; foreach($data['categories'] as $category): ?><label><input type="checkbox" name="categories[]" value="<?= $escape($category['key']) ?>" <?= in_array($category['key'],$selected,true)?'checked':'' ?>><span><?= $escape($category['name'].' — '.($category['original_path']??'URL не задан')) ?></span></label><?php endforeach; ?></fieldset><?= $errorText('categories') ?>
<?php require dirname(__DIR__).'/components/admin-product.php'; ?>
<?php else: ?>
<label for="catalog-parent">Родительская категория</label><select id="catalog-parent" name="parent_key"<?= $errorAttr('parent_key') ?>><option value="">Без родителя</option><?php foreach($data['categories'] as $category): if($category['key']===$row['key'])continue; ?><option value="<?= $escape($category['key']) ?>" <?= $value('parent_key')===$category['key']?'selected':'' ?>><?= $escape($category['name'].' — '.($category['original_path']??'URL не задан')) ?></option><?php endforeach; ?></select><?= $errorText('parent_key') ?>
<?php endif; ?>
<?php if($data['canWrite']): ?><div class="editor-save"><button>Сохранить изменения</button><?php if($section==='products'): ?><button name="preview" value="1">Сохранить и просмотреть</button><?php endif; ?></div><?php endif; ?></fieldset></form>
<?php endif; ?>
<?php endif; ?><p><a href="/admin/">Вернуться в панель</a></p>
