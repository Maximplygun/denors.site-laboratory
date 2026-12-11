<?php if($data['items']===[]): ?>
<p>Корзина пока пуста.</p><p><a class="button" href="/shop/">Перейти в каталог</a></p>
<?php else: ?>
<?php require __DIR__.'/selection-lines.php'; ?>
<?php require __DIR__.'/cart-total.php'; ?>
<?php if(!$data['blocked']): ?><p><a class="button" href="/checkout/">Оформить тестовую заявку</a></p><?php endif; ?>
<p><a href="/shop/">Продолжить выбор товаров</a></p>
<?php endif; ?>
