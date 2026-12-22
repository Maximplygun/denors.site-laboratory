<?php if ($hasCatalog) require __DIR__.'/catalog-menu.php'; ?>
<div id="header-sections">
    <a class="drawer-only" href="/">Главная</a>
    <?php if ($sections['services']): ?><a class="shell-services" href="<?= $sections['services'] ?>">Услуги монтажа и сервиса</a><?php endif; ?>
    <div class="drawer-only">
        <?php if ($sections['projects']): ?><a href="<?= $sections['projects'] ?>">Реализованные проекты</a><?php endif; ?>
        <?php require __DIR__.'/information-links.php'; ?>
        <?php if ($data['commerceEnabled']??false): ?><a href="/cart/">Корзина</a><?php endif; ?>
        <?php if ($data['estimatesEnabled']??false): ?><a href="/estimate/">Рассчитать смету</a><?php endif; ?>
    </div>
</div>
