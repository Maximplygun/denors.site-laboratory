<div id="site-top" class="site-utility"><div class="container"><span>Донецк · Пн–Пт 09:30–16:30</span><nav aria-label="Информация о компании"><?php require __DIR__.'/information-links.php'; ?></nav></div></div>
<header class="site-header">
    <div class="site-header__notice">
        <div class="container"><?= ($data['commerceEnabled']??false)?'Тестовый сайт · заявки не отправляются':'Тестовый сайт · оформление заказов пока недоступно' ?></div>
    </div>
    <div class="container site-header__inner">
        <?php require __DIR__ . '/site-brand.php'; ?>
        <p class="visually-hidden">Продажа, монтаж и техническое обслуживание систем безопасности объектов!</p>
        <?php if ($data['catalogEnabled'] ?? false): ?>
        <form class="shell-search" role="search" action="/shop/"><input type="search" name="q" maxlength="120" placeholder="Поиск оборудования" aria-label="Поиск оборудования"><button aria-label="Искать"><svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="10" cy="10" r="6"/><path d="m15 15 6 6"/></svg></button></form>
        <?php endif; ?>
        <?php if ($data['commerceEnabled'] ?? false): $cartCount=($data['cartCount'] ?? static fn()=>0)(); ?><a class="shell-cart" aria-label="Корзина, товаров <?= (int)$cartCount ?>" href="/cart/">Корзина <b><?= (int)$cartCount ?></b></a><?php endif; ?>
        <nav class="site-header__nav" aria-label="Основная навигация">
            <?php require __DIR__ . '/site-nav-links.php'; ?>
        </nav>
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
                <div class="mobile-navigation__links"><nav class="drawer-information" aria-label="О компании"><?php require __DIR__.'/information-links.php'; ?></nav></div>
                <div class="mobile-navigation__footer"><a class="button" href="#site-contacts">Связаться с нами</a></div>
            </div>
        </dialog>
    </div>
</header>
<script type="module" src="/assets/js/mobile-navigation.js?v=day15modal"></script>
<script type="module" src="/assets/js/catalog-menu.js"></script>
