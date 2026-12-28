<a href="/admin/products/">К товарам</a>
<p>Атрибутов в библиотеке — <?= count($data['definitions']) ?></p>
<?php foreach ([''=>[]]+$data['definitions'] as $key=>$attr):
    $open=$posted!==null && ($posted['attribute_id']??'')===$key;
    if ($open) $attr=$posted;
?>
<details <?= $open?'open':'' ?>><summary><?= $escape($attr['name']??'Создать атрибут') ?></summary>
<form class="catalog-form" method="post" action="/admin/products/?attributes=1">
<fieldset <?= $data['canWrite']?'':'disabled' ?>>
<input type="hidden" name="csrf" value="<?= $escape($data['csrf']) ?>">
<input type="hidden" name="attribute_id" value="<?= $escape($key) ?>">
<input type="hidden" name="version" value="<?= (int)($attr['version']??0) ?>">
<label>Название<input name="name" maxlength="100" required value="<?= $escape($attr['name']??'') ?>"></label>
<label>Код<input name="code" maxlength="80" placeholder="Из названия" value="<?= $escape($attr['code']??'') ?>"></label>
<label>Единица измерения<input name="unit" maxlength="30" value="<?= $escape($attr['unit']??'') ?>"></label>
<label>Тип<select name="type"><?php foreach(['text'=>'Текст','number'=>'Число','boolean'=>'Да или нет','select'=>'Выпадающий список','multi'=>'Несколько значений'] as $k=>$label): ?>
<option value="<?= $k ?>" <?= ($attr['type']??'')===$k?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></label>
<label>Варианты для списков, по одному на строку<textarea name="choices" rows="3"><?= $escape(is_array($attr['choices']??null)?implode("\n",$attr['choices']):($attr['choices']??'')) ?></textarea></label>
<input type="hidden" name="visibility_present" value="1">
<label><input name="visible" type="checkbox" <?= ($attr['visible']??!$open)?'checked':'' ?>> Показывать в характеристиках</label>
<label>Порядок<input type="number" min="0" name="position" value="<?= (int)($attr['position']??0) ?>"></label>
<label><input type="checkbox" name="filter" <?= !empty($attr['filter'])?'checked':'' ?>> Использовать в фильтрах</label>
<label>Категории (по умолчанию все)<select multiple name="categories[]"><?php foreach($data['categories'] as $cat): ?>
<option value="<?= $cat['key'] ?>" <?= in_array($cat['key'],(array)($attr['categories']??[]),true)?'selected':'' ?>><?= $escape($cat['name']) ?></option>
<?php endforeach; ?></select></label>
<button>Сохранить</button>
<?php if($key): ?><button name="delete" value="1">Удалить свободный атрибут</button><?php endif; ?>
</fieldset></form></details>
<?php endforeach; ?>
