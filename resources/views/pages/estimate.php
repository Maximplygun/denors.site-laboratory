<?php
use Denors\Commerce\Cart;
$receipt=$data['receipt']??null;
$values=$data['values']??[]; $errors=$data['fieldErrors']??[];
$value=static fn(string $key):string=>is_string($values[$key]??null)?$values[$key]:'';
$heading=$receipt?'Тестовая смета сохранена':'Ориентировочная смета';
?>
<!doctype html>
<html lang="ru"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow"><title><?= $escape($heading) ?> — Денорс</title>
<?php require dirname(__DIR__).'/components/site-styles.php'; ?>
<link rel="stylesheet" href="/assets/css/commerce.css?v=day15">
</head><body class="site-page">
<a class="skip-link" href="#main">К содержимому</a>
<?php require dirname(__DIR__).'/components/site-header.php'; ?>
<main class="container commerce estimate stack" id="main" tabindex="-1">
<h1><?= $escape($heading) ?></h1>
<p class="muted">Тестовый режим: смета сохраняется без отправки менеджеру. Используйте тестовые контакты. Смета и корзина независимы.</p>
<?php if ($receipt): ?>
    <p>Тестовая смета №<?= (int)$receipt['id'] ?> сохранена. Компания не получала уведомление.</p>
    <ul><?php foreach ($receipt['snapshot']['items'] as $item): ?><li><?= $escape($item['name']) ?> — <?= $item['quantity'] ?> шт.</li><?php endforeach; ?></ul>
    <?php if ($receipt['snapshot']['services']): ?><h2>Выбранные услуги</h2><ul><?php foreach ($receipt['snapshot']['services'] as $service): ?><li><?= $escape($service['name']) ?> — стоимость рассчитывается индивидуально.</li><?php endforeach; ?></ul><?php endif; ?>
    <?php if ($receipt['known_total_kopecks']!==null): ?><p>Оборудование с указанной ценой: <?= $escape(Cart::money($receipt['known_total_kopecks'])) ?></p><?php endif; ?>
    <a class="button" href="/shop/">Вернуться в каталог</a>
<?php else: ?>
    <?php require dirname(__DIR__).'/components/form-errors.php'; ?>
    <?php if ($data['items']===[]): ?><p>Смета пока пуста. Добавьте оборудование из карточки товара.</p><a class="button" href="/shop/">Выбрать оборудование</a>
    <?php else: ?>
        <?php $data['selectionPath']='/estimate/'; $data['selectionPrefix']='estimate-quantity'; require dirname(__DIR__).'/components/selection-lines.php'; ?>
        <div class="commerce__total stack">
            <?php if ($data['known_total_kopecks']!==null): ?><p><strong>Оборудование с указанной ценой: <?= $escape(Cart::money($data['known_total_kopecks'])) ?></strong></p><?php endif; ?>
            <?php if ($data['price_pending']): ?><p>В смете есть товары без цены. Стоимость нужно уточнить у менеджера.</p><?php endif; ?>
            <p>Стоимость услуг рассчитывается индивидуально и не включена в сумму оборудования. Расчёт ориентировочный.</p>
        </div>
        <?php if ($data['blocked']): ?><p class="commerce__error">Удалите недоступные товары перед сохранением сметы.</p>
        <?php else: ?>
        <form action="/estimate/" method="post" class="commerce__form stack">
            <input type="hidden" name="action" value="submit"><input type="hidden" name="csrf" value="<?= $escape($data['csrf']) ?>"><input type="hidden" name="submission_key" value="<?= $escape($data['submission_key']) ?>"><input type="hidden" name="snapshot" value="<?= $escape($data['snapshot']) ?>">
            <fieldset class="commerce__services stack"><legend>Услуги — необязательно</legend>
                <?php foreach ($data['services'] as $id=>$service): ?><label class="check"><input type="checkbox" name="services[]" value="<?= $escape($id) ?>" <?= is_array($values['services']??null)&&in_array($id,$values['services'],true)?'checked':'' ?>><span><?= $escape($service['name']) ?> — стоимость рассчитывается индивидуально</span></label><?php endforeach; ?>
            </fieldset>
            <?php foreach (['object_type'=>['Тип объекта',120],'object_details'=>['Параметры объекта — необязательно',2000]] as $key=>[$label,$max]): ?>
            <div class="field"><label for="estimate-<?= $key ?>"><?= $escape($label) ?></label>
                <?php if ($key==='object_type'): ?><input class="field__control" id="estimate-<?= $key ?>" name="<?= $key ?>" maxlength="<?= $max ?>" required value="<?= $escape($value($key)) ?>" <?= isset($errors[$key])?'aria-invalid="true" aria-describedby="estimate-'.$key.'-error"':'' ?>>
                <?php else: ?><textarea class="field__control" id="estimate-<?= $key ?>" name="<?= $key ?>" maxlength="<?= $max ?>" rows="3" <?= isset($errors[$key])?'aria-invalid="true" aria-describedby="estimate-'.$key.'-error"':'' ?>><?= $escape($value($key)) ?></textarea><?php endif; ?>
                <?php if (isset($errors[$key])): ?><p class="field__error" id="estimate-<?= $key ?>-error"><?= $escape($errors[$key]) ?></p><?php endif; ?>
            </div>
            <?php endforeach; ?>
            <?php require dirname(__DIR__).'/components/customer-fields.php'; ?>
            <button class="button" type="submit">Сохранить тестовую смету</button>
        </form>
        <?php endif; ?>
        <a href="/shop/">Добавить другое оборудование</a>
    <?php endif; ?>
<?php endif; ?>
</main>
<?php require dirname(__DIR__).'/components/site-footer.php'; ?>
</body></html>
