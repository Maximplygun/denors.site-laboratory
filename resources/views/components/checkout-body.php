<?php
$values=$data['values']??[];
$value=static fn(string $key):string=>is_string($values[$key]??null)?$values[$key]:'';
?>
<?php if($data['items']===[] || $data['blocked']): ?><p>Проверьте состав корзины перед оформлением.</p><a class="button" href="/cart/">Вернуться в корзину</a>
<?php else: ?>
<ul class="commerce__lines" role="list"><?php foreach($data['items'] as $item): ?><li><?= $escape($item['name']) ?> — <?= $item['quantity'] ?> шт.</li><?php endforeach; ?></ul>
<?php require __DIR__.'/cart-total.php'; ?>
<form action="/checkout/" method="post" class="commerce__form stack">
    <input type="hidden" name="csrf" value="<?= $escape($data['csrf']) ?>"><input type="hidden" name="submission_key" value="<?= $escape($data['submission_key']) ?>"><input type="hidden" name="snapshot" value="<?= $escape($data['snapshot']) ?>">
    <div class="field"><label for="customer-name">Имя</label><input class="field__control" id="customer-name" name="name" autocomplete="name" minlength="2" maxlength="120" value="<?= $escape($value('name')) ?>" required></div>
    <div class="field"><label for="customer-phone">Телефон с кодом страны</label><input class="field__control" id="customer-phone" name="phone" type="tel" autocomplete="tel" maxlength="40" value="<?= $escape($value('phone')) ?>" required></div>
    <div class="field"><label for="customer-email">Электронная почта — необязательно</label><input class="field__control" id="customer-email" name="email" type="email" autocomplete="email" maxlength="254" value="<?= $escape($value('email')) ?>"></div>
    <div class="field"><label for="customer-comment">Комментарий — необязательно</label><textarea class="field__control" id="customer-comment" name="comment" rows="4" maxlength="2000"><?= $escape($value('comment')) ?></textarea></div>
    <div hidden><label>Оставьте поле пустым<input name="website" tabindex="-1" autocomplete="off"></label></div>
    <label class="check"><input type="checkbox" name="consent" value="1" <?= $value('consent')==='1'?'checked':'' ?> required><span>Согласен на обработку указанных контактных данных для ответа на заявку.</span></label>
    <button class="button" type="submit">Сохранить тестовую заявку</button>
    <a href="/cart/">Изменить состав корзины</a>
</form>
<?php endif; ?>
