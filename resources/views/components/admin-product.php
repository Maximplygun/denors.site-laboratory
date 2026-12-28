<?php
$editor=$row['editor']??[];
$get=static function($key,$default='') use($posted,$editor){
    $v=$posted!==null?($posted[$key]??''):($editor[$key]??$default);
    return is_scalar($v)?(string)$v:'';
};
$published=$posted===null?($editor['published']??true):isset($posted['publish']);
$gallery=$data['gallery'];
$html=$posted!==null?$get('rich_html'):($editor['html']??'');
if (!$html && $value('description_text')!=='') $html='<p>'.nl2br($escape($value('description_text')),false).'</p>';
$html=\Denors\Catalog\ProductHtml::clean($html);
?>
<?php
$primary=$get('primary');
if ($posted===null && !$primary) $primary=$data['defaults']['primary']??$row['categories'][0]??'';
?>
<label>Основная категория<select name="primary" <?= $errorAttr('primary') ?>>
<option value="">Выберите категорию</option>
<?php foreach($data['options'] as $key=>$name): ?>
<option value="<?= $key ?>" data-ancestors="<?= implode(' ',$data['parents'][$key]) ?>" <?= $primary===$key?'selected':'' ?>><?= $escape($name) ?></option>
<?php endforeach; ?>
</select></label><?= $errorText('primary') ?>
<?php if (!empty($row['categories'])): ?><small>Текущие связи — <?= $escape(implode(', ',array_intersect_key(array_column($data['categories'],'name','key'),array_flip($row['categories'])))) ?>. Импортированные связи сохраняются.</small><?php endif; ?>
<label>Акционная цена, ₽<input name="sale_price" inputmode="decimal" value="<?= $escape($get('sale_price',!empty($editor['sale'])?$editor['sale']/100:'')) ?>"></label>
<label>Порядок<input name="position" min="0" max="99999" type="number" value="<?= (int)$get('position',0) ?>"></label>
<?php if (!empty($editor['copy_review'])): ?><label><input type="checkbox" name="reviewed" value="1"> Проверены название, артикул, SEO и изображения копии</label><?php endif; ?>
<label><input type="checkbox" name="publish"  value="1" <?= $published?'checked':'' ?>> Опубликовать товар</label>
<?php if($data['newProduct']): ?>
<label>Slug до первого сохранения<input name="slug" value="<?= $escape($get('slug')) ?>"></label>
<?php else: ?>
<p><?= isset($row['source_payload']) && str_contains($row['source_payload'],'"origin":"admin"')?'Адрес создан в админке':'Существующий URL — сохранён при переносе' ?>. Изменение требует отдельного согласования 301.</p>
<label>Slug<input readonly value="<?= $escape(basename($row['original_path'])) ?>"></label>
<?php if (($data['user']['role']??'')==='administrator' && $row['source_payload']==='{"origin":"admin"}'): ?>
<details><summary>Изменить адрес с перенаправлением</summary>
<p>Смена URL может повлиять на поисковый трафик. Старый адрес будет постоянно перенаправлять на новый.</p>
<label>Новый slug<input name="replacement_slug" value="<?= $escape($get('replacement_slug')) ?>"></label>
<label><input name="confirm_redirect" type="checkbox" value="1"> Подтверждаю смену URL и 301</label>
</details>
<?php endif; ?>
<button type="button" data-copy="<?= $escape($row['original_path']) ?>">Скопировать URL</button>
<?php endif; ?>
</section>
<section data-panel="Описание">
<?php if (\Denors\Import\ProductCsv::suspectText($row['description_text'])): ?><p role="status">В исходном описании есть сомнительные символы. Сверьте размеры и единицы с паспортом модели.</p><?php endif; ?>
<div class="rich-tools" hidden>
<?php foreach(['p'=>'Абзац','h2'=>'H2','h3'=>'H3','h4'=>'H4','bold'=>'Жирный','italic'=>'Курсив','insertUnorderedList'=>'• Список','insertOrderedList'=>'1. Список','createLink'=>'Ссылка','unlink'=>'Убрать ссылку','insertTable'=>'Таблица','blockquote'=>'Цитата','undo'=>'Отменить','redo'=>'Повторить','removeFormat'=>'Очистить'] as $cmd=>$label): ?>
<button type="button" data-format="<?= $cmd ?>"><?= $label ?></button>
<?php endforeach; ?>
</div>
<div class="rich-box" role="textbox" aria-multiline="true" aria-label="Описание" hidden><?= $html ?></div>
<label>HTML описания<textarea name="rich_html" rows="10"><?= $escape($html) ?></textarea></label>
</section>
<section data-panel="Характеристики">
<label>Поиск в библиотеке<input type="search" data-attr-search placeholder="Название атрибута"></label>
<p><a target="_blank" rel="noopener" href="/admin/products/?attributes=1">Справочник атрибутов</a> · Для нового атрибута укажите название и значение.</p>
<?php
$pairs=[];
foreach ($editor['attributes']??[] as $key=>$val) $pairs[]=['key'=>$key,'value'=>$val];
if (!$pairs) foreach($row['specifications'] as $name=>$val) $pairs[]=['name'=>$name,'value'=>$val];
if (isset($posted['spec']) && is_array($posted['spec'])) $pairs=$posted['spec'];
$pairs[]=[];
foreach ($pairs as $i=>$pair): if (!is_array($pair)) continue; ?>
<div class="attr-row" data-initial="<?= $escape(json_encode($pair['value']??'',JSON_THROW_ON_ERROR)) ?>">
<select aria-label="Атрибут" name="spec[<?= (int)$i ?>][key]"><option value="">Новый атрибут</option>
<?php foreach($data['definitions'] as $key=>$a): ?><option value="<?= $key ?>" data-categories="<?= implode(' ',$a['categories']) ?>" data-kind="<?= $a['type'] ?>" data-unit="<?= $escape($a['unit']) ?>" data-values="<?= $escape(json_encode($a['choices']??[],JSON_THROW_ON_ERROR)) ?>" <?= ($pair['key']??'')===$key?'selected':'' ?>><?= $escape(trim($a['name'].' '.$a['unit'])) ?></option><?php endforeach; ?>
</select>
<input name="spec[<?= (int)$i ?>][name]" placeholder="Новое название" aria-label="Новое название" value="<?= $escape($pair['name']??'') ?>">
<input name="spec[<?= (int)$i ?>][value]" placeholder="Значение" aria-label="Значение" value="<?= $escape(\Denors\Catalog\CatalogChanges::displayValue($pair['value']??'')) ?>">
<button type="button" data-up aria-label="Выше">↑</button><button type="button" data-down aria-label="Ниже">↓</button><button type="button" data-remove>Удалить</button>
</div>
<?php endforeach; ?>
<button type="button" data-add>Добавить характеристику</button>
</section>
<section data-panel="Изображения">
<?php foreach($gallery as $i=>$image):
    $pic=$posted['gallery'][$i]??$image; ?>
<div class="edit-photo">
<img width="88" height="88" src="<?= $escape($image['path']) ?>" alt="">
<label>Главное<input type="radio" name="main_image" value="<?= $i ?>" <?= ($posted['main_image']??'')===(string)$i?'checked':'' ?>></label>
<label>Порядок<input type="number" min="0" name="gallery[<?= $i ?>][order]" value="<?= (int)$pic['order'] ?>"></label>
<label>ALT<input name="gallery[<?= $i ?>][alt]" value="<?= $escape($pic['alt']) ?>"></label>
<label>Убрать<input type="checkbox" name="gallery[<?= $i ?>][remove]" <?= isset($pic['remove'])?'checked':'' ?>></label>
</div>
<?php endforeach; ?>
<label>Добавить изображения<input type="file" accept="image/jpeg,image/png,image/webp" name="photos[]" multiple></label>
<p>Для замены отметьте старое изображение и загрузите новое. После ошибки файл нужно выбрать повторно.</p>
</section>
<section data-panel="SEO">
<?php
$override=$row['original_path'] && isset($data['seoStore'])?$data['seoStore']->published($row['original_path']):null;
$defaults=$override??$data['defaults']??['title'=>$row['seo_title']?:$row['name'],'description'=>$row['seo_description']??''];
?>
<p><?= $override?'Отображается опубликованная запись раздела SEO. Она имеет приоритет.':'Оставьте поля пустыми для использования импорта или шаблона.' ?></p>
<label>Title<input name="manual_title" maxlength="1000" value="<?= $escape($get('manual_title')) ?>" placeholder="<?= $escape($defaults['title']) ?>"><small data-count></small></label>
<label>Description<textarea rows="4" name="manual_description" maxlength="1000" placeholder="<?= $escape($defaults['description']??'') ?>"><?= $escape($get('manual_description')) ?></textarea><small data-count></small></label>
<div class="search-snippet" data-fixed="<?= (int)(bool)$override ?>"><small></small><strong></strong><span></span></div>
<label>Robots<select name="robots"><option value="">Индексировать</option><option value="noindex" <?= $get('robots')==='noindex'?'selected':'' ?>>Не индексировать</option></select></label>
<p>На тестовом сайте индексация всегда запрещена.</p>
<button type="button" data-auto-seo>Сбросить SEO и соцсети к автоматическим значениям</button>
<details><summary>Дополнительные настройки SEO</summary>
<p>Open Graph и Twitter используют заголовок, описание и главное фото. Product и BreadcrumbList формируются автоматически.</p>
<?php foreach(['mpn'=>'MPN','gtin'=>'GTIN','og_title'=>'Open Graph Title','og_description'=>'Open Graph Description','twitter_title'=>'Twitter Title','twitter_description'=>'Twitter Description'] as $key=>$label): ?>
<label><?= $label ?><input name="<?= $key ?>" maxlength="1000" value="<?= $escape($get($key)) ?>" placeholder="<?= $escape(match($key){'manual_title'=>$row['seo_title'],'manual_description'=>$row['seo_description']??'',default=>''}) ?>"></label>
<?php endforeach; ?>
<?php foreach(['og_image'=>'Open Graph','twitter_image'=>'Twitter'] as $key=>$label): ?>
<label><?= $label ?> Image<select name="<?= $key ?>"><option value="">Главное изображение</option>
<?php foreach($gallery as $i=>$pic): ?><option value="<?= $escape($pic['path']) ?>" <?= $get($key)===$pic['path']?'selected':'' ?>>Фото <?= $i+1 ?></option><?php endforeach; ?>
</select></label><?php endforeach; ?>
<label>Canonical<input data-canonical readonly value="<?= $escape($row['original_path']) ?>"></label>
</details>
</section>
<section data-panel="Связанные товары">
<p>Без ручных рекомендаций товары подбираются из категории. Для поиска введите минимум два символа.</p>
<?php foreach(['related'=>'Рекомендации','accessories'=>'Аксессуары','compatible'=>'Совместимое оборудование'] as $key=>$label): ?>
<div class="link-picker">
<label><?= $label ?><input type="search" autocomplete="off" maxlength="120" placeholder="Название, артикул или ID"></label>
<input type="hidden" name="<?= $key ?>" value="<?= implode(',',$data['links'][$key]) ?>">
<div class="link-results" aria-live="polite"></div>
<div class="link-selected">
<?php foreach ($data['links'][$key] as $linked): $chosen=$data['chosen'][$linked]??null; ?>
<button type="button" data-id="<?= $linked ?>" title="Убрать из подборки">
<?php if ($chosen): ?><img width="40" height="40" alt="" src="<?= $escape($chosen['image']) ?>"><?php endif; ?>
<span><?= $chosen?$escape($chosen['name'].' · '.$chosen['sku']):'Недоступный товар' ?></span> Убрать</button>
<?php endforeach; ?>
</div>
</div>
<?php endforeach; ?>
</section>
<?php if ($data['preview']): ?>
<details open><summary>Сохранённая карточка</summary><h2><?= $escape($value('h1')) ?></h2><?= $html ?>
<?php if ($published): ?><a href="<?= $escape($row['original_path']) ?>" target="_blank" rel="noopener">Открыть товар</a><?php endif; ?></details>
<?php endif; ?>
<input type="hidden" name="editor_complete" value="1">
