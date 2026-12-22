<?php if ($hasCatalog) require __DIR__.'/catalog-menu.php'; ?>
<div id="header-sections">
    <a class="drawer-only" href="/">Главная</a>
    <?php if ($sections['services']): ?><a href="<?= $sections['services'] ?>">Услуги</a><?php endif; ?>
    <details class="shell-more">
        <summary aria-label="Ещё разделы сайта">Ещё</summary>
        <div>
            <?php if ($sections['projects']): ?><a href="/#home-content-projects">Реализованные проекты</a><?php endif; ?>
            <?php require __DIR__.'/information-links.php'; ?>
            <a href="#site-contacts">Связаться</a>
        </div>
    </details>
    <?php if ($data['commerceEnabled']??false): ?><a class="drawer-only" href="/cart/">Корзина</a><?php endif; ?>
    <?php if ($data['estimatesEnabled']??false): ?><a class="site-header__link" href="/estimate/">Рассчитать смету</a><?php endif; ?>
</div>
