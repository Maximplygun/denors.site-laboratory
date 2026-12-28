<?php
$sections = isset($data['headerSections']) ? $data['headerSections']() : ['services'=>'/uslugi/','projects'=>null];
$hasCatalog = $data['catalogEnabled'] ?? false;
?>
<div id="site-top" class="site-utility">
    <div class="container">
        <?php $compactContacts=true; require __DIR__.'/header-contacts.php'; ?>
        <nav aria-label="Информация о компании"><?php require __DIR__.'/information-links.php'; ?></nav>
    </div>
</div>
<header class="site-header">
    <svg class="brand-filter" width="0" height="0" aria-hidden="true" focusable="false">
        <defs>
            <!-- Tint only the dark lettering. Keep the light ring and orange centre. -->
            <filter id="denors-ink" color-interpolation-filters="sRGB">
                <feColorMatrix type="matrix" values="0 0 0 0 0.192
                                                    0 0 0 0 0.180
                                                    0 0 0 0 0.506
                                                   -3 0 0 0 1.35" result="ink"/>
                <feComposite in="ink" in2="SourceGraphic" operator="atop" result="lettering"/>
                <feMerge>
                    <feMergeNode in="lettering"/>
                    <feMergeNode in="lettering"/>
                </feMerge>
            </filter>
        </defs>
    </svg>
    <div class="container site-header__inner">
        <?php require __DIR__ . '/site-brand.php'; ?>
        <p class="visually-hidden">Продажа, монтаж и техническое обслуживание систем безопасности объектов!</p>
        <?php if ($hasCatalog) require __DIR__.'/header-search.php'; ?>
        <nav class="site-header__nav" aria-label="Основная навигация">
            <?php require __DIR__ . '/site-nav-links.php'; ?>
        </nav>
        <?php $headerChannels = ($data['contactChannels'] ?? \Denors\Support\ContactChannels::defaults())->channels; ?>
        <?php foreach ($headerChannels as $contact): if (str_starts_with($contact['href'], 'mailto:')): ?>
            <a class="shell-email" href="<?= $escape($contact['href']) ?>">
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="m3 6 9 7 9-7"/></svg>
                <?= $escape($contact['label']) ?>
            </a>
        <?php break; endif; endforeach; ?>
        <div class="shell-phones">
            <?php foreach ($headerChannels as $phone): ?>
                <?php if (str_starts_with($phone['href'],'tel:')): ?>
                    <a href="<?= $escape($phone['href']) ?>"><?= $escape($phone['label']) ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php if ($data['commerceEnabled'] ?? false): $cartCount=($data['cartCount'] ?? static fn()=>0)(); ?><a class="shell-cart" aria-label="<?= $cartCount ? 'Корзина, товаров '.(int)$cartCount : 'Корзина пуста' ?>" href="/cart/"><svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24"><path d="M2 3h3l3 13h11l3-10H6"/><circle cx="10" cy="20" r="1.25"/><circle cx="18" cy="20" r="1.25"/></svg><b><?= (int)$cartCount ?></b></a><?php endif; ?>
        <button class="mobile-navigation__toggle" type="button" aria-label="Открыть меню" aria-expanded="false" aria-controls="mobile-menu" hidden>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        </button>
        <dialog class="mobile-navigation" id="mobile-menu" aria-labelledby="mobile-menu-title">
            <div class="mobile-navigation__panel">
                <div class="mobile-navigation__heading">
                    <h2 id="mobile-menu-title">Меню</h2>
                    <button class="mobile-navigation__close" type="button" aria-label="Закрыть меню" data-modal-close autofocus>
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    </button>
                </div>
                <?php if ($hasCatalog): ?>
                <div class="drawer-tabs" role="group" aria-label="Содержимое меню">
                    <button type="button" aria-controls="header-catalog" aria-pressed="true">Каталог</button>
                    <button type="button" aria-controls="header-sections" aria-pressed="false">Разделы сайта</button>
                </div>
                <?php endif; ?>
                <div class="mobile-navigation__links">
                    <div class="mobile-navigation__footer"><?php $compactContacts=false; require __DIR__.'/header-contacts.php'; ?></div>
                </div>
            </div>
        </dialog>
    </div>
</header>
<script type="module" src="/assets/js/mobile-navigation.js?v=float1"></script>
<?php if ($hasCatalog): ?>
<script type="module" src="/assets/js/service-menu.js?v=1"></script>
<script type="module" src="/assets/js/catalog-menu.js?v=services1"></script>
<script type="module" src="/assets/js/header-search.js?v=services1"></script>
<?php endif; ?>
