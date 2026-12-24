<?php if ($hasCatalog) require __DIR__.'/catalog-menu.php'; ?>
<div id="header-sections">
    <a class="drawer-only" href="/">Главная</a>
    <div class="service-nav">
        <a class="shell-services" href="/uslugi/">Услуги монтажа и сервиса</a>
        <details class="service-disclosure">
            <summary aria-label="Список услуг" aria-controls="service-links">
                <svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><path d="m4 6 4 4 4-4" stroke="currentColor" stroke-width="1.6" fill="none"/></svg>
            </summary>
            <div id="service-links"><?php $compactLabels=false; require __DIR__.'/service-links.php'; ?></div>
        </details>
    </div>
    <div class="drawer-only">
        <?php if ($sections['projects']): ?><a href="<?= $sections['projects'] ?>">Реализованные проекты</a><?php endif; ?>
        <?php require __DIR__.'/information-links.php'; ?>
        <?php if ($data['commerceEnabled']??false): ?><a href="/cart/">Корзина</a><?php endif; ?>
        <?php if ($data['estimatesEnabled']??false): ?><a href="/estimate/">Рассчитать смету</a><?php endif; ?>
    </div>
</div>
