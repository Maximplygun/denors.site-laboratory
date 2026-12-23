<?php
use Denors\Commerce\Cart;
$receipt=$data['receipt']??null;
$context=$data['catalogContext']??null;
$values=$data['values']??($context?['services'=>[$context['service']]]:[]); $errors=$data['fieldErrors']??[];
$value=static fn(string $key):string=>is_string($values[$key]??null)?$values[$key]:'';
?>
<div class="estimate-content" data-estimate-content>
<?php if($context): ?><p class="muted" data-catalog-context><?= $escape($context['service_name'].' · '.$context['category_name']) ?></p><input type="hidden" name="catalog_service" value="<?= $escape($context['service']) ?>" form="estimate-request"><input type="hidden" name="catalog_category" value="<?= $escape($context['category_key']) ?>" form="estimate-request"><?php endif; ?>
<?php if ($receipt): ?>
    <div class="estimate-content__scroll" role="status" tabindex="-1" data-estimate-success>
        <h2>Тестовая смета сохранена</h2>
        <p>Тестовая смета №<?= (int)$receipt['id'] ?> сохранена. Компания не получала уведомление.</p>
        <ul><?php foreach ($receipt['snapshot']['items'] as $item): ?><li><?= $escape($item['name']) ?> — <?= (int)$item['quantity'] ?> шт.</li><?php endforeach; ?></ul>
        <?php if ($receipt['snapshot']['services']): ?><h3>Выбранные услуги</h3><ul><?php foreach ($receipt['snapshot']['services'] as $service): ?><li><?= $escape($service['name']) ?> — стоимость рассчитывается индивидуально.</li><?php endforeach; ?></ul><?php endif; ?>
        <?php if ($receipt['known_total_kopecks']!==null): ?><p>Оборудование с указанной ценой: <?= $escape(Cart::money($receipt['known_total_kopecks'])) ?></p><?php endif; ?>
        <a class="button" href="/shop/">Вернуться в каталог</a>
    </div>
<?php else: ?>
    <div class="estimate-content__scroll">
        <?php if ($data['estimateTestMode']??true): ?><p class="estimate-content__notice">Тестовый режим — заявка не отправляется менеджеру.<span> Используйте тестовые контакты.</span></p><?php endif; ?>
        <?php require __DIR__.'/form-errors.php'; ?>
        <div class="estimate-content__columns">
        <section class="estimate-content__section" aria-labelledby="estimate-equipment-title">
            <h2 id="estimate-equipment-title">Оборудование и услуги</h2>
            <?php if ($data['items']===[]): ?><p><strong>Оборудование пока не добавлено</strong></p>
            <p class="muted">Вы можете выбрать оборудование из каталога или отправить запрос на расчёт услуг.</p>
            <a class="button button--secondary" href="/shop/">Добавить оборудование</a>
            <?php else: ?>
            <ul class="estimate-items" aria-label="Выбранное оборудование">
            <?php foreach ($data['items'] as $item): $id=(int)$item['source_id']; ?>
                <li class="estimate-item" data-estimate-item data-price="<?= $item['price_kopecks']===null?'':(int)$item['price_kopecks'] ?>">
                    <?php if (isset($data['images'][$id])): ?><img src="<?= $escape($data['images'][$id]) ?>" alt="" width="52" height="52" loading="lazy">
                    <?php else: ?><span class="estimate-item__placeholder" aria-hidden="true">—</span><?php endif; ?>
                    <div class="estimate-item__identity">
                        <?php if ($item['original_path']): ?><a class="estimate-item__name" href="<?= $escape($item['original_path']) ?>" title="<?= $escape($item['name']) ?>"><?= $escape($item['name']) ?></a><?php else: ?><span><?= $escape($item['name']) ?></span><?php endif; ?>
                        <small>Артикул: <?= $escape($item['sku']?:'не указан') ?></small>
                    </div>
                    <form action="/estimate/" method="post" class="estimate-item__quantity" data-estimate-change>
                        <input type="hidden" name="csrf" value="<?= $escape($data['csrf']) ?>"><input type="hidden" name="product_id" value="<?= $id ?>"><input type="hidden" name="action" value="update">
                        <button type="button" data-step="-1" aria-label="Уменьшить количество: <?= $escape($item['name']) ?>" hidden>−</button>
                        <label class="visually-hidden" for="estimate-quantity-<?= $id ?>">Количество: <?= $escape($item['name']) ?></label>
                        <input id="estimate-quantity-<?= $id ?>" name="quantity" type="number" min="1" max="<?= Cart::MAX_QUANTITY ?>" step="1" inputmode="numeric" value="<?= (int)$item['quantity'] ?>" required>
                        <button type="button" data-step="1" aria-label="Увеличить количество: <?= $escape($item['name']) ?>" hidden>+</button>
                        <button type="submit" data-estimate-fallback>Обновить</button>
                    </form>
                    <span class="estimate-item__price" data-line-total><?= $item['price_kopecks']===null?'Цена уточняется':$escape(Cart::money($item['price_kopecks']*$item['quantity'])) ?></span>
                    <form action="/estimate/" method="post" data-estimate-change>
                        <input type="hidden" name="csrf" value="<?= $escape($data['csrf']) ?>"><input type="hidden" name="product_id" value="<?= $id ?>"><input type="hidden" name="action" value="remove">
                        <button class="estimate-item__remove" type="submit" aria-label="Удалить: <?= $escape($item['name']) ?>">×</button>
                    </form>
                </li>
            <?php endforeach; ?>
            </ul>
            <a href="/shop/">Добавить оборудование</a>
            <?php endif; ?>
            <?php if (!$data['blocked']): ?>
            <fieldset class="estimate-content__section estimate-services"><legend>Дополнительные услуги</legend>
                <?php foreach ($data['services'] as $id=>$service): ?><label class="check"><input type="checkbox" name="services[]" form="estimate-request" value="<?= $escape($id) ?>" <?= is_array($values['services']??null)&&in_array($id,$values['services'],true)?'checked':'' ?>><span><?= $escape($service['name']) ?><small>Стоимость рассчитывается индивидуально</small></span></label><?php endforeach; ?>
            </fieldset>
            <?php endif; ?>
        </section>
        <?php if (!$data['blocked']): ?>
        <form action="/estimate/" method="post" class="estimate-form" id="estimate-request" data-estimate-submit>
            <input type="hidden" name="action" value="submit"><input type="hidden" name="csrf" value="<?= $escape($data['csrf']) ?>"><input type="hidden" name="submission_key" value="<?= $escape($data['submission_key']) ?>"><input type="hidden" name="snapshot" value="<?= $escape($data['snapshot']) ?>">
            <section class="estimate-content__section" aria-labelledby="estimate-object-title">
                <h2 id="estimate-object-title">Информация об объекте</h2>
                <div class="field"><label for="estimate-object_type">Тип объекта</label>
                    <select class="field__control" id="estimate-object_type" name="object_type" required <?= isset($errors['object_type'])?'aria-invalid="true" aria-describedby="estimate-object_type-error"':'' ?>>
                        <option value="">Выберите тип объекта</option>
                        <?php $types=require dirname(__DIR__,3).'/config/estimate-object-types.php'; if($value('object_type')!==''&&!in_array($value('object_type'),$types,true))$types[]=$value('object_type'); foreach($types as $type): ?><option value="<?= $escape($type) ?>" <?= $value('object_type')===$type?'selected':'' ?>><?= $escape($type) ?></option><?php endforeach; ?>
                    </select>
                    <?php if(isset($errors['object_type'])): ?><p class="field__error" id="estimate-object_type-error"><?= $escape($errors['object_type']) ?></p><?php endif; ?>
                </div>
                <div class="field"><label for="estimate-object_details"><?= $data['items'] ? 'Параметры объекта — необязательно' : 'Описание задачи или параметры объекта' ?></label><textarea class="field__control" id="estimate-object_details" name="object_details" maxlength="2000" rows="2" placeholder="Площадь, количество помещений, особенности монтажа или другие пожелания" <?= isset($errors['object_details'])?'aria-invalid="true" aria-describedby="estimate-object_details-error"':'' ?>><?= $escape($value('object_details')) ?></textarea>
                    <?php if(isset($errors['object_details'])): ?><p class="field__error" id="estimate-object_details-error"><?= $escape($errors['object_details']) ?></p><?php endif; ?>
                </div>
            </section>
            <section class="estimate-content__section estimate-contacts" aria-labelledby="estimate-contact-title"><h2 id="estimate-contact-title">Контактные данные</h2><?php require __DIR__.'/customer-fields.php'; ?></section>
        </form>
        <?php elseif($data['blocked']): ?><p class="commerce__error">Удалите недоступные товары перед сохранением сметы.</p><?php endif; ?>
        </div>
    </div>
    <div class="estimate-content__footer">
        <div><strong data-estimate-total aria-live="polite"><?= !$data['items'] ? 'Без оборудования' : 'Оборудование: '.($data['known_total_kopecks']===null?'цена уточняется':$escape(Cart::money($data['known_total_kopecks']))) ?></strong><small>Услуги рассчитываются отдельно<?= $data['price_pending']?'. Есть товары без цены':'' ?></small></div>
        <button class="button" type="submit" form="estimate-request" <?= $data['blocked']?'disabled':'' ?>>Отправить на расчёт</button>
    </div>
<?php endif; ?>
</div>
