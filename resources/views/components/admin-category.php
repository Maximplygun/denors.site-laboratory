<?php
$manual=$posted??$data['overrides'];
$published=$posted===null?($row['published']??true):isset($posted['publish']);
$html=$posted===null?($row['rendered_html']??''):\Denors\Catalog\ProductHtml::clean($value('rich_html'));
$images=['image_path'=>'Карточка категории','hero_image'=>'Первый экран','body_image'=>'Иллюстрация к тексту',
    'og_image'=>'Open Graph','twitter_image'=>'Twitter'];
?>
<input type="hidden" name="category_form" value="1">
<label><input name="publish" type="checkbox" value="1" <?= $published?'checked':'' ?>> Опубликовать раздел</label>
<p>Скрытие раздела также скрывает его подразделы до повторной публикации.</p>
<label>Порядок<input name="position" type="number" min="0" max="999999" value="<?= $escape($value('position')) ?>"></label>
<label>H1<input name="h1" value="<?= $escape($value('h1')) ?>" placeholder="Название категории"></label>
<label>Краткое описание<textarea name="intro" maxlength="420" rows="3"><?= $escape($value('intro')) ?></textarea></label>
<h2>Текст под товарами</h2>
<label>Заголовок H2<input name="body_heading" value="<?= $escape($value('body_heading')) ?>" placeholder="Название категории"></label>
<?php require __DIR__.'/admin-rich-text.php'; ?>
<h2>SEO</h2>
<p>Оставьте поля пустыми для использования импорта или автоматического значения. Опубликованные правки раздела SEO имеют приоритет.</p>
<label>Canonical<input readonly value="<?= $escape($row['original_path']??'') ?>"></label>
<label>Индексация<select name="robots"><option value="">По правилам сайта</option><option value="noindex" <?= $value('robots')==='noindex'?'selected':'' ?>>Не индексировать</option></select></label>
<?php foreach(['seo_title'=>'Title','seo_description'=>'Meta Description','og_title'=>'Open Graph Title','og_description'=>'Open Graph Description','twitter_title'=>'Twitter Title','twitter_description'=>'Twitter Description'] as $field=>$label): ?>
<label><?= $label ?><input maxlength="1000" name="<?= $field ?>" value="<?= $escape(is_string($manual[$field]??null)?$manual[$field]:'') ?>" placeholder="<?= $escape($row[$field]??'') ?>"></label>
<?php endforeach; ?>
<h2>Изображения</h2>
<p>Достаточно картинки карточки. Первый экран и соцсети могут использовать её автоматически. JPEG, PNG или WebP до 5 МБ и 12 Мп.</p>
<label>ALT основной картинки<input name="alt" value="<?= $escape($value('alt')) ?>"></label>
<label>ALT иллюстрации к тексту<input name="body_alt" value="<?= $escape($value('body_alt')) ?>"></label>
<?php foreach($images as $field=>$label): ?>
<label><?= $label ?><input type="file" name="<?= $field ?>" accept="image/png,image/jpeg,image/webp"></label>
<?php if(!empty($row[$field])): ?><img width="112" loading="lazy" src="<?= $escape($row[$field]) ?>" alt="<?= $label ?>"><?php endif; ?>
<?php if(isset($data['overrides'][$field])): ?><label><input type="checkbox" name="reset_<?= $field ?>"> Сбросить замену</label><?php endif; ?>
<?php endforeach; ?>
<input type="hidden" name="category_complete" value="1">
