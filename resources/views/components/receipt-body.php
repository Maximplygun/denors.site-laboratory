<p>Тестовая заявка №<?= (int)$data['receipt']['id'] ?> сохранена. Компания не получала уведомление; заказ и оплата не выполнялись.</p>
<ul class="commerce__lines" role="list"><?php foreach($data['receipt']['items'] as $item): ?><li><?= $escape($item['name']) ?> — <?= (int)$item['quantity'] ?> шт.</li><?php endforeach; ?></ul>
<p><a class="button" href="/shop/">Вернуться в каталог</a></p>
