<?php use Denors\Commerce\Cart; ?>
<?php if($data['items']===[]): ?>
<p>Корзина пока пуста.</p><p><a class="button" href="/shop/">Перейти в каталог</a></p>
<?php else: ?>
<ul class="commerce__lines" role="list">
<?php foreach($data['items'] as $item): ?>
    <li class="commerce__line stack">
        <h2 class="commerce__name"><?php if($item['original_path']!==null): ?><a href="<?= $escape($item['original_path']) ?>"><?= $escape($item['name']) ?></a><?php else: ?><?= $escape($item['name']) ?><?php endif; ?></h2>
        <?php if($item['sku']!==''): ?><p class="muted">Артикул: <?= $escape($item['sku']) ?></p><?php endif; ?>
        <?php if(in_array($item['stock_status'],['missing','outofstock'],true)): ?><p class="commerce__error">Товар недоступен. Удалите его из корзины или уточните условия у компании.</p>
        <?php elseif($item['price_kopecks']!==null): ?><p><?= $escape(Cart::money($item['price_kopecks'])) ?> за единицу · <?= $escape(Cart::money($item['price_kopecks']*$item['quantity'])) ?> за <?= $item['quantity'] ?> шт.</p>
        <?php else: ?><p>Стоимость уточняется у компании.</p><?php endif; ?>
        <div class="commerce__actions">
            <form method="post" action="/cart/" class="commerce__quantity">
                <input type="hidden" name="csrf" value="<?= $escape($data['csrf']) ?>"><input type="hidden" name="product_id" value="<?= $item['source_id'] ?>"><input type="hidden" name="action" value="update">
                <label for="quantity-<?= $item['source_id'] ?>">Количество</label>
                <input class="field__control" id="quantity-<?= $item['source_id'] ?>" type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" max="99" required>
                <button class="button button--secondary" type="submit">Обновить</button>
            </form>
            <form method="post" action="/cart/">
                <input type="hidden" name="csrf" value="<?= $escape($data['csrf']) ?>"><input type="hidden" name="product_id" value="<?= $item['source_id'] ?>"><input type="hidden" name="action" value="remove">
                <button class="button button--secondary" type="submit" aria-label="<?= $escape('Удалить '.$item['name']) ?>">Удалить</button>
            </form>
        </div>
    </li>
<?php endforeach; ?>
</ul>
<?php require __DIR__.'/cart-total.php'; ?>
<?php if(!$data['blocked']): ?><p><a class="button" href="/checkout/">Оформить тестовую заявку</a></p><?php endif; ?>
<p><a href="/shop/">Продолжить выбор товаров</a></p>
<?php endif; ?>
