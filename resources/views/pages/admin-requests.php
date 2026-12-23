<?php
use Denors\Admin\{RequestDesk,ContactSettings};
use Denors\Support\Money;
$settings=$data['section']==='settings';$kind=$data['kind']??'order';
$values=$data['values']??($settings?($data['settings']['values']??[]):[]);
$value=static fn(string $key,string $fallback=''):string=>is_string($values[$key]??null)?$values[$key]:$fallback;
$version=$value('version',(string)($settings?($data['settings']['version']??0):($data['entry']['version']??0)));
$field=static function(string $key,string $label,string $default='',bool $area=false)use($values,$data,$escape):void{
    $raw=$values[$key]??$default;$text=is_string($raw)?$raw:'';$error=$data['errors'][$key]??null;
    ?><label for="request-<?= $escape($key) ?>"><?= $escape($label) ?></label><?php if($area): ?><textarea rows="5" id="request-<?= $escape($key) ?>" name="<?= $escape($key) ?>"<?= $error?' aria-invalid="true" aria-describedby="error-'.$escape($key).'"':'' ?>><?= $escape($text) ?></textarea><?php else: ?><input id="request-<?= $escape($key) ?>" name="<?= $escape($key) ?>" value="<?= $escape($text) ?>"<?= $error?' aria-invalid="true" aria-describedby="error-'.$escape($key).'"':'' ?>><?php endif; ?><?php if($error): ?><p class="error" id="error-<?= $escape($key) ?>"><?= $escape($error) ?></p><?php endif;
};
?>
<h1><?= $settings?'Настройки связи':'Заказы, сметы и обращения' ?></h1>

<?php if(isset($data['error'])): ?><p class="error" role="alert"><?= $escape($data['error']) ?></p><?php endif; ?>
<?php if(!empty($data['errors'])): ?><ul class="error"><?php foreach($data['errors'] as $key=>$message): ?><li><?= $escape($message) ?></li><?php endforeach; ?></ul><?php endif; ?>
<?php if($data['denied']??false): ?><p role="alert">Доступ запрещён.</p>
<?php elseif($settings&&isset($data['settings'])): ?>
<p>Пустые каналы скрываются. Указывайте только действующие контакты компании. Настройка почты здесь меняет публичную ссылку, отправку писем не включает.</p>
<form class="catalog-form" method="post" action="/admin/contact-settings/"><input type="hidden" name="csrf" value="<?= $escape($data['csrf']) ?>"><input type="hidden" name="version" value="<?= $escape($version) ?>">
<?php foreach(ContactSettings::LABELS as $key=>$label)$field($key,$label); ?>
<?php $options = (is_array($values['product_page'] ?? null) ? array_filter($values['product_page'], 'is_scalar') : []) + \Denors\Admin\ContactSettings::PRODUCT_DEFAULTS; ?>
<fieldset><legend>Страница товара</legend>
<?php foreach (['help_title'=>'Заголовок консультации','help_text'=>'Текст консультации','banner_title'=>'Заголовок баннера','banner_text'=>'Текст баннера','estimate_label'=>'Кнопка сметы','contact_label'=>'Кнопка связи'] as $key=>$label): ?>
<label><?= $label ?><input name="product_page[<?= $key ?>]" value="<?= $escape($options[$key]) ?>" maxlength="<?= str_ends_with($key,'_label') ? 48 : 300 ?>"></label>
<?php endforeach; ?>
<?php foreach (['show_help'=>'Показывать консультацию','show_banner'=>'Показывать баннер'] as $key=>$label): ?>
<label class="content-check"><input type="checkbox" name="product_page[<?= $key ?>]" value="1" <?= !empty($options[$key])?'checked':'' ?>> <?= $label ?></label>
<?php endforeach; ?>
<label>Рекомендации (0 — скрыть)<input type="number" name="product_page[related_count]" min="0" max="4" required value="<?= (int)$options['related_count'] ?>"></label>
</fieldset>
<label class="content-check"><input type="checkbox" name="mobile_panel" value="1"<?= (($values['mobile_panel']??false)===true||($values['mobile_panel']??'')==='1')?' checked':'' ?>> Показывать мобильную Glass-панель</label>
<button>Сохранить контакты и панель</button></form>
<h2>История настроек · UTC</h2><?php foreach($data['revisions'] as $revision): ?><details><summary><?= $escape($revision['created_at']) ?> · сотрудник #<?= $escape((string)$revision['actor_id']) ?></summary><h3>До изменения</h3><pre class="request-text"><?= $escape(json_encode(json_decode($revision['before_json']??'null',true),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)) ?></pre><h3>После изменения</h3><pre class="request-text"><?= $escape(json_encode(json_decode($revision['after_json'],true),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)) ?></pre></details><?php endforeach; ?>
<?php elseif($data['new']??false): ?>
<h2>Зарегистрировать обращение</h2><p>Для обращения, уже полученного менеджером. Укажите канал и основание обработки контактов. Эта форма не отправляет сообщение клиенту.</p>
<form class="catalog-form" method="post" action="/admin/requests/?type=inquiry&amp;new=1"><input type="hidden" name="csrf" value="<?= $escape($data['csrf']) ?>"><input type="hidden" name="submission_key" value="<?= $escape($data['submissionKey']) ?>">
<?php $field('customer_name','Имя');$field('phone','Телефон (если предоставлен)');$field('email','Почта (если предоставлена)'); ?>
<label for="request-channel">Канал</label><select id="request-channel" name="channel"><?php foreach(RequestDesk::CHANNELS as $key=>$label): ?><option value="<?= $escape($key) ?>"<?= $value('channel','phone')===$key?' selected':'' ?>><?= $escape($label) ?></option><?php endforeach; ?></select>
<?php $field('comment','Содержание обращения','',true);$field('source_note','Источник и основание обработки контактов','',true); ?><button>Зарегистрировать</button></form>
<?php elseif(isset($data['entry'])): $entry=$data['entry']; ?>
<p><a href="/admin/requests/?type=<?= $escape($kind) ?>">← <?= $escape(RequestDesk::KINDS[$kind]) ?></a></p><h2>Заявка #<?= $escape((string)$entry['id']) ?></h2>
<p><?= $escape($entry['created_at']) ?> UTC · <?= $escape(RequestDesk::STATUSES[$entry['workflow_status']]??$entry['workflow_status']) ?></p>
<?php if(str_starts_with($entry['source_status'],'test_')): ?><p><strong>Тестовая заявка. Реальное письмо не отправлялось.</strong></p><?php endif; ?>
<dl class="catalog-source"><dt>Клиент</dt><dd><?= $escape($entry['customer_name']) ?></dd><dt>Телефон</dt><dd><?= $escape($entry['phone']) ?></dd><dt>Почта</dt><dd><?= $escape($entry['email']??'—') ?></dd><dt>Комментарий клиента</dt><dd><?= $escape($entry['comment']) ?></dd>
<?php if($kind==='inquiry'): ?><dt>Канал</dt><dd><?= $escape($entry['channel']==='test_web'?'Сайт · тест':(RequestDesk::CHANNELS[$entry['channel']]??$entry['channel'])) ?></dd><?php if (isset($entry['web'])): $web=$entry['web']; ?>
<dt>Тип обращения</dt><dd><?= $escape(\Denors\Controllers\ConsultationController::TYPES[$web['type']] ?? $web['type']) ?></dd>
<dt>Страница обращения</dt><dd><?= $escape($web['source']) ?></dd>
<?php if (isset($web['service'])): ?><dt>Услуга</dt><dd><?= $escape($web['service']) ?></dd><?php endif; ?>
<?php if (isset($web['product'])): $p=$web['product']; ?>
<dt>Товар</dt><dd>#<?= (int)$p['id'] ?> <?= $escape($p['name']) ?> · Арт. <?= $escape($p['sku'] ?? '') ?><br><?= $escape($p['url']) ?></dd>
<?php endif; endif; ?>
<dt>Внутренний источник</dt><dd><?= $escape($entry['source_note']) ?></dd><?php endif; ?></dl>
<?php if(isset($entry['snapshot'])): ?><h3>Состав на момент отправки</h3><div class="events" role="region" aria-label="Состав заявки" tabindex="0"><table><thead><tr><th>Товар</th><th>Артикул</th><th>Количество</th><th>Цена за единицу</th></tr></thead><tbody><?php foreach($entry['snapshot']['items'] as $item): ?><tr><td><?= $escape($item['name']) ?></td><td><?= $escape($item['sku']) ?></td><td><?= $escape((string)$item['quantity']) ?></td><td><?= $escape(Money::format($item['price_kopecks']===null?null:(int)$item['price_kopecks'])??'Уточняется') ?></td></tr><?php endforeach; ?></tbody></table></div>
<p>Известная стоимость оборудования: <?= $escape(Money::format($entry['known_total_kopecks']===null?null:(int)$entry['known_total_kopecks'])??'Уточняется') ?><?= (int)$entry['price_pending']?' · Есть позиции для индивидуального расчёта.':'' ?></p>
<?php if($kind==='estimate'): ?><h3>Услуги и параметры объекта</h3><ul><?php foreach($entry['snapshot']['services']??[] as $service): ?><li><?= $escape($service['name']) ?> · <?= $escape(Money::format($service['price_kopecks']===null?null:(int)$service['price_kopecks'])??'Индивидуальный расчёт') ?></li><?php endforeach; ?></ul><?php if(empty($entry['snapshot']['services'])): ?><p>Услуги не выбраны.</p><?php endif; ?><dl class="catalog-source"><dt>Тип объекта</dt><dd><?= $escape($entry['snapshot']['object']['object_type']??'—') ?></dd><dt>Параметры</dt><dd><?= $escape($entry['snapshot']['object']['object_details']??'') ?></dd></dl><?php endif; endif; ?>
<?php if(isset($entry['snapshot']['object']['catalog_context'])): $source=$entry['snapshot']['object']['catalog_context']; ?><dl class="catalog-source"><dt>Источник из каталога</dt><dd><a href="<?= $escape($source['source_path']) ?>"><?= $escape($source['category_name']) ?></a></dd><dt>Сценарий перехода</dt><dd><?= $escape($source['service_name']) ?></dd><dt>ID категории</dt><dd><?= $escape($source['category_key']) ?></dd></dl><?php endif; ?>
<h3>Обработка · только для сотрудников</h3><form class="catalog-form" method="post" action="/admin/requests/?<?= $escape(http_build_query(['type'=>$kind,'id'=>$entry['id']])) ?>"><input type="hidden" name="csrf" value="<?= $escape($data['csrf']) ?>"><input type="hidden" name="version" value="<?= $escape($version) ?>"><label for="request-status">Статус</label><select id="request-status" name="status"><?php foreach(RequestDesk::STATUSES as $key=>$label): ?><option value="<?= $escape($key) ?>"<?= $value('status',$entry['workflow_status'])===$key?' selected':'' ?>><?= $escape($label) ?></option><?php endforeach; ?></select>
<?php $field('note','Внутренний комментарий (до 4000 символов)','',true); ?><button>Сохранить обработку</button></form>
<h3>История · UTC</h3><?php foreach($entry['events'] as $event): ?><article class="request-event"><p><?= $escape($event['created_at']) ?> · сотрудник #<?= $escape((string)$event['actor_id']) ?> · <?= $escape(RequestDesk::STATUSES[$event['old_status']]??'Создание') ?> → <?= $escape(RequestDesk::STATUSES[$event['new_status']]??$event['new_status']) ?></p><p class="request-text"><?= $escape($event['note']) ?></p></article><?php endforeach; ?>
<?php elseif(isset($data['listing'])): ?>
<div class="request-summary"><?php foreach($data['summary'] as $type=>$summary): ?><section><h2><a href="/admin/requests/?type=<?= $escape($type) ?>"><?= $escape($summary['label']) ?></a></h2><p>Всего: <?= array_sum($summary['counts']) ?> · Новых: <?= (int)($summary['counts']['new']??0) ?></p></section><?php endforeach; ?></div>
<h2><?= $escape(RequestDesk::KINDS[$kind]) ?></h2><?php if($kind==='inquiry'): ?><p><a href="/admin/requests/?type=inquiry&amp;new=1">Зарегистрировать обращение</a></p><?php endif; ?>
<form method="get" action="/admin/requests/"><input type="hidden" name="type" value="<?= $escape($kind) ?>"><label for="filter-status">Статус</label><select id="filter-status" name="status"><option value="">Все</option><?php foreach(RequestDesk::STATUSES as $key=>$label): ?><option value="<?= $escape($key) ?>"<?= $data['filter']===$key?' selected':'' ?>><?= $escape($label) ?></option><?php endforeach; ?></select><button>Показать</button></form>
<p>Всего по фильтру: <?= (int)$data['listing']['total'] ?>. Страница <?= $data['page'] ?>.</p><div class="events" role="region" aria-label="Список заявок" tabindex="0"><table><thead><tr><th>Заявка</th><th>Клиент</th><th>Дата · UTC</th><th>Статус</th></tr></thead><tbody><?php foreach($data['listing']['rows'] as $row): ?><tr><td><a href="/admin/requests/?<?= $escape(http_build_query(['type'=>$kind,'id'=>$row['id']])) ?>">#<?= $escape((string)$row['id']) ?></a><?= str_starts_with($row['source_status'],'test_')?' · тест':'' ?></td><td><?= $escape($row['customer_name']) ?></td><td><?= $escape($row['created_at']) ?></td><td><span class="admin-status admin-status--<?= $escape($row['workflow_status']) ?>"><?= $escape(RequestDesk::STATUSES[$row['workflow_status']]??$row['workflow_status']) ?></span></td></tr><?php endforeach; ?></tbody></table></div>
<?php if(!$data['listing']['rows']): ?><p>Заявок по выбранному фильтру нет.</p><?php endif; ?>
<nav aria-label="Страницы заявок"><?php foreach([-1=>'Назад',1=>'Далее'] as $delta=>$label): $page=$data['page']+$delta;if($page<1||($delta===1&&$data['page']*25>=$data['listing']['total']))continue; ?><a href="/admin/requests/?<?= $escape(http_build_query(['type'=>$kind,'status'=>$data['filter'],'page'=>$page])) ?>"><?= $escape($label) ?></a><?php endforeach; ?></nav>
<?php endif; ?>
