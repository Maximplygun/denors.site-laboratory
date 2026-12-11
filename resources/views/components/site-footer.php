<footer class="site-footer">
    <div class="container site-footer__grid">
        <div class="site-footer__intro stack">
            <?php require __DIR__ . '/site-brand.php'; ?>
            <p class="muted">ООО «ДЕНОРС»</p>
            <p class="muted">Продажа, монтаж и техническое обслуживание систем безопасности объектов!</p>
            <nav class="site-footer__nav" aria-label="Навигация в подвале">
                <a href="/">На главную</a>
                <?php foreach ($data['informationPages'] ?? [] as $informationPage): ?>
                <?php if ($informationPage->originalPath === '/contacts/'): ?><a href="/blog/">Блог</a><?php endif; ?>
                <a href="<?= $escape($informationPage->originalPath) ?>"><?= $escape($informationPage->h1) ?></a>
                <?php endforeach; ?>
                <a href="#main">К содержимому</a>
            </nav>
        </div>
        <section class="site-footer__contacts stack" id="site-contacts" aria-labelledby="site-contacts-title" tabindex="-1">
            <h2 class="site-footer__title" id="site-contacts-title">Связаться с нами</h2>
            <address class="site-footer__address">
                <a class="site-footer__phone" href="tel:+79493731846">+7 (949) 373-18-46</a>
                <a class="site-footer__phone" href="tel:+79493731818">+7 (949) 373-18-18</a>
                <a href="mailto:sale@denors.ru">sale@denors.ru</a>
                <p>ДНР, г. Донецк,<br>ул. Университетская, 28</p>
            </address>
        </section>
        <section class="stack" aria-labelledby="site-hours-title">
            <h2 class="site-footer__title" id="site-hours-title">Время работы</h2>
            <dl class="site-footer__hours">
                <div><dt>Понедельник — пятница</dt><dd>09:30–16:30</dd></div>
                <div><dt>Суббота — воскресенье</dt><dd>Выходной</dd></div>
            </dl>
            <p class="muted">Обработка онлайн-заказов — в рабочее время.</p>
        </section>
    </div>
    <div class="container site-footer__bottom">
        <span>Денорс · тестовое окружение</span>
        <span>Сайт находится в разработке</span>
    </div>
</footer>
