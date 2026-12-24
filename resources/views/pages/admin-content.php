<?php
use Denors\Content\ContentRegistry;
$kind=$data['kind'];$entry=$data['entry']??null;$values=$data['values']??($entry['values']??[]);$errors=$data['errors']??[];
$titles=['page'=>'Страницы','post'=>'Статьи блога','blog_category'=>'Категории блога','service'=>'Услуги','project'=>'Проекты','review'=>'Отзывы','hero'=>'Hero и кнопки','layout'=>'Видимость блоков'];
$labels=['title'=>'Заголовок','h1'=>'H1','lead'=>'Вступление','body_text'=>'Текст','author'=>'Подпись автора','source_note'=>'Внутренний источник','confirmed'=>'Подтверждение','position'=>'Порядок','accent'=>'Вторая строка','primary_label'=>'Основная кнопка','secondary_label'=>'Вторая кнопка','primary_target'=>'Основное действие','secondary_target'=>'Второе действие'];
$value=static fn(string $key):string=>is_scalar($values[$key]??null)?(string)$values[$key]:'';
$checked=static fn(string $key):bool=>in_array($values[$key]??null,[true,'1'],true);
$errorAttr=static fn(string $key):string=>isset($errors[$key])?' aria-invalid="true" aria-describedby="content-error-'.$key.'"':'';
$errorText=static fn(string $key):string=>isset($errors[$key])?'<p class="error" id="content-error-'.$key.'">'.$escape($errors[$key]).'</p>':'';
$url=static fn(array $query):string=>'/admin/content/?'.http_build_query($query);
?>
<h1><?= $escape($titles[$kind]) ?></h1>
<nav class="content-tabs" aria-label="Виды контента"><?php foreach($titles as $key=>$label): ?><a href="<?= $escape($url(['type'=>$key])) ?>" <?= $key===$kind?'aria-current="page"':'' ?>><?= $label ?></a><?php endforeach; ?></nav>
<?php if($data['denied']??false): ?><p role="alert">Доступ запрещён.</p><?php endif; ?>
<?php if($data['error']??null): ?><div class="error" role="alert" tabindex="-1" autofocus><p><?= $escape($data['error']) ?></p><?php foreach($errors as $key=>$message): ?><p><?= $escape(($labels[$key]??$key).': '.$message) ?></p><?php endforeach; ?></div><?php endif; ?>
<?php if(isset($data['listing'])): ?>
<p>Черновик не меняет сайт. Публикация доступна администратору. Старые адреса сохраняются.</p>
<?php if(in_array($kind,ContentRegistry::CUSTOM,true)&&$data['canWrite']): ?><a href="<?= $escape($url(['type'=>$kind,'new'=>'1'])) ?>">Создать черновик</a><?php endif; ?>
<?php if(!$data['listing']): ?><p>Материалы пока не добавлены. Пустой блок на сайте скрыт.</p><?php else: ?>
<div class="events"><table><caption><?= $escape($titles[$kind]) ?></caption><thead><tr><th>Материал</th><th>Адрес</th><th>Состояние</th></tr></thead><tbody>
<?php foreach($data['listing'] as $row): $record=$row['record']; ?><tr><td><a href="<?= $escape($url(['type'=>$kind,'key'=>$row['key']])) ?>"><?= $escape($row['label']) ?></a></td><td><?= $escape($row['path']??'Блок сайта, без отдельного URL') ?></td><td><?= $record===null?'Исходные данные':($record['published_json']===null?'Черновик; на сайте исходная версия или скрытый материал':($record['draft_json']===$record['published_json']?'Опубликовано':'Опубликовано; есть новый черновик')) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
<?php elseif($entry!==null): ?>
<p><strong><?= $escape($entry['label']) ?></strong> · версия <?= (int)$entry['version'] ?> · <?= $escape($entry['path']??'Отдельный URL не создаётся') ?></p>
<p><a href="<?= $escape($url(['type'=>$kind,'key'=>$entry['key']])) ?>">Открыть актуальные данные</a><?php if($entry['record']): ?> · <a href="<?= $escape($url(['type'=>$kind,'key'=>$entry['key'],'preview'=>'1'])) ?>">Предпросмотр сохранённого черновика</a><?php endif; ?></p>
<?php if($data['preview']??false): ?>
<section class="content-preview" aria-labelledby="content-preview-title"><h2 id="content-preview-title">Предпросмотр черновика — не публикация</h2>
<?php if($kind==='layout'): ?><dl><?php foreach($entry['values'] as $key=>$enabled): ?><dt><?= $escape($key) ?></dt><dd><?= $enabled?'Показывать при наличии опубликованных материалов':'Скрыть' ?></dd><?php endforeach; ?></dl>
<?php else: ?><h2><?= $escape(($value('h1')?:$value('title'))?:$entry['label']) ?></h2><?php if($value('accent')!==''): ?><p><?= $escape($value('accent')) ?></p><?php endif; ?><?php if($value('lead')!==''): ?><p><?= $escape($value('lead')) ?></p><?php endif; ?><?php if($value('author')!==''): ?><p><?= $escape($value('author')) ?></p><?php endif; ?>
<?php $data['contentBlocks']=$data['previewBlocks'];$data['contentHeadingLevel']=3;require dirname(__DIR__).'/components/content-blocks.php'; ?>
<?php if($kind==='hero'): ?><p>Основная кнопка: <?= $escape($value('primary_label')) ?> (<?= $escape($value('primary_target')) ?>). Вторая: <?= $escape($value('secondary_label')) ?> (<?= $escape($value('secondary_target')) ?>).</p><?php endif; ?>
<?php endif; ?></section>
<?php else: ?>
<p>Сначала сохраните черновик и проверьте предпросмотр. При ошибках версия сайта не меняется. HTML не исполняется.</p>
<form class="catalog-form" action="<?= $escape($url(['type'=>$kind,'key'=>$entry['key']])) ?>" method="post"><input type="hidden" name="csrf" value="<?= $escape($data['csrf']) ?>"><input type="hidden" name="version" value="<?= $escape(array_key_exists('version',$values)?$value('version'):(string)$entry['version']) ?>"><fieldset <?= $data['canWrite']?'':'disabled' ?>><legend>Содержимое</legend>
<?php if($kind==='layout'): ?>
<?php foreach(['solutions'=>'Направления работы','service'=>'Оборудование и обслуживание','contact'=>'Контактный блок','services'=>'Карточки услуг','projects'=>'Подтверждённые проекты','reviews'=>'Подтверждённые отзывы'] as $key=>$label): ?><label class="content-check"><input type="checkbox" name="<?= $key ?>" value="1" <?= $checked($key)?'checked':'' ?>><span><?= $label ?></span></label><?php endforeach; ?><p>Новые блоки показываются только с опубликованными подтверждёнными материалами. На главной — первые 6 по порядку; отзывы также доступны на /reviews/.</p>
<?php else: ?>
<?php if(isset($entry['base']['slug'])): ?>
<p>Адрес закреплён за страницей. Slug — <?= $escape(basename($entry['path'])) ?>. SEO Title и Description редактируются в разделе SEO.</p>
<label>Изображение <input name="image" placeholder="/assets/images/example.webp" value="<?= $escape($value('image')) ?>"<?= $errorAttr('image') ?>></label><?= $errorText('image') ?>
<?php if ($entry['base']['slug']!==''): ?>
<label>Порядок <input type="number" min="0" max="9999" name="position" value="<?= $escape($value('position')) ?>"<?= $errorAttr('position') ?>></label><?= $errorText('position') ?>
<label class="content-check"><input type="checkbox" name="show_menu" value="1" <?= $checked('show_menu')?'checked':'' ?>>Показывать в меню и подвале</label>
<?php else: ?><input type="hidden" name="position" value="0"><?php endif; ?>
<?php endif; ?>
<?php foreach($kind==='hero'?['title','accent','lead','primary_label','secondary_label']:array_merge(['title'],in_array($kind,['page','post'],true)?['h1']:[],$kind==='page'?['lead']:[]) as $key): ?><label for="content-<?= $key ?>"><?= $escape($labels[$key]) ?></label><input id="content-<?= $key ?>" name="<?= $key ?>" maxlength="<?= match($key){'lead'=>isset($entry['base']['slug'])?500:($kind==='page'?5000:3000),'primary_label','secondary_label'=>80,'title','accent'=>$kind==='hero'?255:500,default=>500} ?>" value="<?= $escape($value($key)) ?>"<?= $errorAttr($key) ?>><?= $errorText($key) ?><?php endforeach; ?>
<?php if($kind==='hero'): ?>
<?php foreach(['primary_target','secondary_target'] as $key): ?><label for="content-<?= $key ?>"><?= $escape($labels[$key]) ?></label><select id="content-<?= $key ?>" name="<?= $key ?>"<?= $errorAttr($key) ?>><?php foreach(['visit'=>'Выезд специалиста','callback'=>'Заказать звонок','contact'=>'Контакты компании','solutions'=>'Направления на главной','catalog'=>'Каталог оборудования','estimate'=>'Ориентировочная смета','blog'=>'Блог'] as $target=>$label): ?><option value="<?= $target ?>" <?= $value($key)===$target?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select><?= $errorText($key) ?><?php endforeach; ?><p>Произвольные URL не принимаются. Кнопки отключённых модулей/скрытых направлений не выводятся.</p>
<?php else: ?>
<label for="content-body_text">Текст: ## Заголовок, абзацы через пустую строку, - пункт или 1. пункт</label><textarea id="content-body_text" name="body_text" rows="18" maxlength="60000"<?= $errorAttr('body_text') ?>><?= $escape($value('body_text')) ?></textarea><?= $errorText('body_text') ?>
<?php if(in_array($kind,ContentRegistry::CUSTOM,true)): ?>
<?php if($kind==='review'): ?><label for="content-author">Подпись автора, разрешённая для публикации</label><input id="content-author" name="author" maxlength="255" value="<?= $escape($value('author')) ?>"<?= $errorAttr('author') ?>><?= $errorText('author') ?><?php endif; ?>
<label for="content-position">Порядок в блоке</label><input id="content-position" name="position" type="number" min="0" max="9999" value="<?= $escape($value('position')?:'0') ?>"<?= $errorAttr('position') ?>><?= $errorText('position') ?>
<label for="content-source_note">Внутренний источник: документ/переписка — не выводится на сайт</label><textarea id="content-source_note" name="source_note" rows="3" maxlength="2000"<?= $errorAttr('source_note') ?>><?= $escape($value('source_note')) ?></textarea><?= $errorText('source_note') ?>
<label class="content-check"><input id="content-confirmed" type="checkbox" name="confirmed" value="1" <?= $checked('confirmed')?'checked':'' ?><?= $errorAttr('confirmed') ?>><span>Данные проверены, права на публикацию подтверждены.</span></label><?= $errorText('confirmed') ?>
<p>Публикация создаёт карточку, не новый SEO-адрес. Для главной включите соответствующий блок. Услуги здесь не добавляют тарифы или позиции в смету.</p>
<?php endif; ?>
<?php endif; ?>
<?php endif; ?>
<?php if($data['canWrite']): ?><button name="action" value="save_draft">Сохранить черновик</button><?php endif; ?>
<?php if($data['canPublish']): ?><button name="action" value="publish">Опубликовать</button><?php if($entry['record']&&$entry['record']['published_json']!==null): ?><button name="action" value="unpublish" formnovalidate><?= in_array($kind,ContentRegistry::CUSTOM,true)?'Скрыть материал':'Вернуть исходную версию сайта' ?></button><?php endif; ?><?php endif; ?>
</fieldset></form>
<?php endif; ?>
<?php endif; ?><p><a href="<?= $escape($url(['type'=>$kind])) ?>">К списку</a></p>
