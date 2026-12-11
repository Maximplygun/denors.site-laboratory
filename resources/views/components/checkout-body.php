<?php if($data['items']===[] || $data['blocked']): ?><p>Проверьте состав корзины перед оформлением.</p><a class="button" href="/cart/">Вернуться в корзину</a>
<?php else: ?>
<ul class="commerce__lines" role="list"><?php foreach($data['items'] as $item): ?><li><?= $escape($item['name']) ?> — <?= $item['quantity'] ?> шт.</li><?php endforeach; ?></ul>
<?php require __DIR__.'/cart-total.php'; ?>
<form action="/checkout/" method="post" class="commerce__form stack">
    <input type="hidden" name="csrf" value="<?= $escape($data['csrf']) ?>"><input type="hidden" name="submission_key" value="<?= $escape($data['submission_key']) ?>"><input type="hidden" name="snapshot" value="<?= $escape($data['snapshot']) ?>">
    <?php require __DIR__.'/customer-fields.php'; ?>
    <button class="button" type="submit">Сохранить тестовую заявку</button>
    <a href="/cart/">Изменить состав корзины</a>
</form>
<?php endif; ?>
