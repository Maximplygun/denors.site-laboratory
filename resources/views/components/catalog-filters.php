<form class="catalog-filter-form" id="catalog-filter-form" action="<?= $escape($action) ?>" method="get" role="search" aria-label="Поиск и фильтры оборудования">
<?php foreach($data['extraParameters']??[] as $key=>$extra): if($key==='stock')continue; ?><input type="hidden" name="<?= $escape($key) ?>" value="<?= $escape($extra) ?>"><?php endforeach; ?>
<div class="field"><label class="field__label" for="search-q">Поиск оборудования</label><input class="field__control" id="search-q" name="q" type="search" maxlength="120" value="<?= $escape($value('q')) ?>" placeholder="Название или артикул"></div>
<?php if(!($data['hidePriceFilters']??false)): ?><fieldset class="catalog-price-filter"><legend>Цена, ₽</legend><div class="field"><label for="search-min">От</label><input class="field__control" id="search-min" name="min" inputmode="decimal" value="<?= $escape($value('min')) ?>"></div><div class="field"><label for="search-max">До</label><input class="field__control" id="search-max" name="max" inputmode="decimal" value="<?= $escape($value('max')) ?>"></div></fieldset><?php endif; ?>
<label class="field">Наличие<select class="field__control" name="stock">
<option value="">Все товары</option>
<?php foreach(['instock'=>'В наличии','onbackorder'=>'Под заказ','outofstock'=>'Нет в наличии'] as $code=>$label): ?>
<option value="<?= $code ?>" <?= $value('stock')===$code?'selected':'' ?>><?= $label ?></option>
<?php endforeach; ?></select></label>
<div id="catalog-sort-mobile"></div>
<div class="catalog-filter-actions"><button class="button" type="submit">Показать товары</button><a class="button button--secondary" href="<?= $escape($action) ?>">Сбросить</a></div><?php foreach($data['attributeFilters']??[] as $param=>$filter): ?>
<label class="field"><?= $escape($filter['name']) ?><select class="field__control" name="<?= $escape($param) ?>">
<option value="">Все значения</option>
<?php foreach($filter['options'] as $option): ?><option <?= $option===$filter['choice']?'selected':'' ?>><?= $escape($option) ?></option><?php endforeach; ?>
</select></label>
<?php endforeach; ?>
</form>
