<footer class="site-footer">
    <div class="container site-footer__grid">
        <div class="site-footer__intro stack">
            <?php require __DIR__ . '/site-brand.php'; ?>
            <p class="muted">ООО «ДЕНОРС»</p>
            <p class="muted">Продажа, монтаж и техническое обслуживание систем безопасности объектов!</p>
        </div>
        <section class="stack"><h2 class="site-footer__title">Каталог</h2><nav class="footer-links" aria-label="Каталог оборудования">
        <?php foreach (array_slice(array_filter($data['navigationCategories'] ?? [], static fn($c)=>!$c['parent_key'] && $c['original_path'] && $c['name']!=='Без категории'),0,4) as $category): ?><a href="<?= $escape($category['original_path']) ?>"><?= $escape($category['name']) ?></a><?php endforeach; ?>
        <?php if ($data['catalogEnabled'] ?? false): ?><a href="/shop/">Весь каталог</a><?php endif; ?>
        <?php if ($data['estimatesEnabled'] ?? false): ?><a href="/estimate/">Рассчитать смету</a><?php endif; ?></nav></section>
        <section class="stack"><h2 class="site-footer__title">Информация</h2><nav class="footer-links" aria-label="Информация"><?php require __DIR__.'/information-links.php'; ?></nav></section>
        <section class="site-footer__contacts stack" id="site-contacts" aria-labelledby="site-contacts-title" tabindex="-1">
            <h2 class="site-footer__title" id="site-contacts-title">Связаться с нами</h2>
            <address class="site-footer__address">
                <?php require __DIR__.'/contact-links.php'; ?>
                <p>ДНР, г. Донецк,<br>ул. Университетская, 28</p>
            </address>

            <h2 class="site-footer__title" id="site-hours-title">Время работы</h2>
            <dl class="site-footer__hours">
                <div><dt>Понедельник — пятница</dt><dd>09:30–16:30</dd></div>
                <div><dt>Суббота — воскресенье</dt><dd>Выходной</dd></div>
            </dl>
            <p class="muted">Обработка онлайн-заказов — в рабочее время.</p>
        </section>
    </div>
    <div class="container site-footer__bottom">
        <span>© <?= date('Y') ?> ООО «ДЕНОРС»</span>
        <a href="#site-top">Наверх ↑</a>
    </div>
</footer>

<?php if($data['mobilePanelEnabled']??true)require __DIR__.'/mobile-bar.php'; ?>
<?php if (!($data['estimatePage']??false)) require __DIR__.'/estimate-modal.php'; ?>
