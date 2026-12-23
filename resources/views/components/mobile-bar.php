<nav class="mobile-bar" aria-label="Быстрая мобильная навигация">
    <a class="mobile-bar__item" href="/" data-mobile-home><svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m3 10 9-7 9 7v11h-7v-7h-4v7H3Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg><span>Главная</span></a>
    <?php if($data['catalogEnabled']??false): ?><a class="mobile-bar__item" href="/shop/" data-mobile-shop><svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 8h16l-1 13H5L4 8Zm4 0V6a4 4 0 0 1 8 0v2" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg><span>Магазин</span></a><?php endif; ?>
    <a class="mobile-bar__item" href="#site-contacts" data-contact-fallback><svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 3H3c0 10 8 18 18 18v-3l-5-3-2 2c-3-1-6-4-7-7l2-2-3-5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg><span>Связаться</span></a>
    <button class="mobile-bar__item" type="button" data-contact-open aria-controls="contact-sheet" aria-expanded="false" hidden><svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 3H3c0 10 8 18 18 18v-3l-5-3-2 2c-3-1-6-4-7-7l2-2-3-5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg><span>Связаться</span></button>
</nav>
<dialog class="contact-sheet" id="contact-sheet" aria-labelledby="contact-sheet-title">
    <section class="contact-sheet__panel">
        <div class="contact-sheet__heading"><h2 id="contact-sheet-title">Связаться с менеджером</h2><button class="contact-sheet__close" type="button" aria-label="Закрыть контакты" data-modal-close autofocus>×</button></div>
        <div class="contact-sheet__links"><?php require __DIR__.'/contact-links.php'; ?></div>
        <?php if (!empty($data['consultation'])): ?><button class="button button--secondary" type="button" data-consultation="consultation">Написать менеджеру</button><?php endif; ?>
        <p class="muted">Обработка обращений — в рабочее время.</p>
    </section>
</dialog>
<script type="module" src="/assets/js/mobile-bar.js?v=cta1"></script>
