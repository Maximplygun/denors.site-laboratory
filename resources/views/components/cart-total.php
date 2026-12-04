<?php use Denors\Commerce\Cart; ?>
<div class="commerce__total stack">
    <?php if($data['known_total_kopecks']!==null): ?><p><strong><?= $data['price_pending']?'Стоимость позиций с указанной ценой:':'Стоимость товаров:' ?> <?= $escape(Cart::money($data['known_total_kopecks'])) ?></strong></p><?php endif; ?>
    <?php if($data['price_pending']): ?><p>В заявке есть товары без указанной цены. Итоговая стоимость требует уточнения.</p><?php endif; ?>
    <p class="muted">Стоимость доставки и условия получения не рассчитаны. Оплата на сайте недоступна.</p>
</div>
