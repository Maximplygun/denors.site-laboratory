<div class="rich-tools" hidden>
<?php foreach(['p'=>'Абзац','h2'=>'H2','h3'=>'H3','h4'=>'H4','bold'=>'Жирный','italic'=>'Курсив','insertUnorderedList'=>'• Список','insertOrderedList'=>'1. Список','createLink'=>'Ссылка','unlink'=>'Убрать ссылку','insertTable'=>'Таблица','blockquote'=>'Цитата','undo'=>'Отменить','redo'=>'Повторить','removeFormat'=>'Очистить'] as $cmd=>$label): ?>
<button type="button" data-format="<?= $cmd ?>"><?= $label ?></button>
<?php endforeach; ?>
</div>
<div class="rich-box" role="textbox" aria-multiline="true" aria-label="Описание" hidden><?= $html ?></div>
<label>HTML описания<textarea name="rich_html" rows="10"><?= $escape($html) ?></textarea></label>
