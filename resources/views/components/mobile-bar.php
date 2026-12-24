<?php
// The header resolves the published services destination once per page.
$shopEnabled = $data['catalogEnabled'] ?? false;
$servicesHref = $sections['services'] ?? ($shopEnabled ? '/shop/#catalog-services-title' : '#site-contacts');
$direct = $messengers = [];
foreach (($data['contactChannels'] ?? \Denors\Support\ContactChannels::defaults())->channels as $channel) {
    $label = $channel['label'];
    if (in_array($label, ['Telegram','MAX'], true)) {
        if (\Denors\Support\ContactChannels::validMessenger($label, $channel['href'])) {
            $messengers[$label] = $channel['href'];
        }
    } else {
        $direct[] = $channel;
    }
}
?>
<nav class="mobile-bar" aria-label="Быстрая мобильная навигация">
    <a class="mobile-bar__item" href="/" data-mobile-home>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10 12 3l9 7v9a2 2 0 0 1-2 2h-4v-7H9v7H5a2 2 0 0 1-2-2Z"/></svg>Главная
    </a>
    <?php if ($shopEnabled): ?>
    <a class="mobile-bar__item" href="/shop/" data-mobile-shop>
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/></svg>Каталог
    </a>
    <?php endif; ?>
    <a class="mobile-bar__item" href="<?= $escape($servicesHref) ?>" data-mobile-services>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3a6 6 0 0 0-5 8L3 17a2.8 2.8 0 0 0 4 4l6-6a6 6 0 0 0 8-7l-4 4-4-1-1-4 4-4Z"/></svg>Услуги
    </a>
    <a class="mobile-bar__item" href="#site-contacts" data-contact-fallback data-contact-open>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h3l2 5-2 2q2 4 6 6l2-2 5 2v3q0 2-2 2C11 21 3 13 3 5q0-2 2-2Z"/></svg>Связь
    </a>
</nav>
<dialog class="contact-sheet" id="contact-sheet" aria-labelledby="contact-sheet-title" aria-describedby="contact-sheet-hint">
    <section class="contact-sheet__panel">
        <div class="contact-sheet__heading">
            <h2 id="contact-sheet-title">Связаться с менеджером</h2>
            <p id="contact-sheet-hint">Выберите удобный способ связи</p>
            <button type="button" class="contact-sheet__close" data-modal-close autofocus aria-label="Закрыть контакты">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M6 18 18 6"/></svg>
            </button>
        </div>
        <?php foreach ($direct as $channel): ?>
        <a class="contact-sheet__row" href="<?= $escape($channel['href']) ?>" rel="noopener noreferrer">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <?php if (str_starts_with($channel['href'],'tel:')): ?>
                <path d="M5 3h3l2 5-2 2q2 4 6 6l2-2 5 2v3q0 2-2 2C11 21 3 13 3 5q0-2 2-2Z"/>
                <?php elseif (str_starts_with($channel['href'],'mailto:')): ?>
                <rect x="2" y="4" width="20" height="16" rx="4"/><path d="m3 7 9 6 9-6"/>
                <?php else: ?><path d="M21 11a9 9 0 0 1-13 8l-5 2 1-6a9 9 0 1 1 17-4Z"/><?php endif; ?>
            </svg>
            <span><?= $escape($channel['label']) ?></span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
        </a>
        <?php endforeach; ?>
        <?php if ($messengers): ?>
        <div class="contact-sheet__messengers">
            <p>Мессенджеры</p>
            <?php foreach (['Telegram','MAX'] as $name): if (!isset($messengers[$name])) continue; ?>
            <a href="<?= $escape($messengers[$name]) ?>" target="_blank" rel="noopener noreferrer">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <?php if ($name==='Telegram'): ?>
                    <path fill="#168aca" d="M2 11 21 3q2-1 1 2l-3 15q-.3 2-2 1l-6-5q-1-1 0-2l7-7-10 7-6-2q-1-.5 0-1Z"/>
                    <?php else: ?>
                    <path fill="#5146df" fill-rule="evenodd" d="M2 21V12a10 10 0 1 1 5 8l-4 2Q2 22 2 21Zm5-5 2-1a5 5 0 1 0-2-4Z"/>
                    <?php endif; ?>
                </svg><?= $name ?>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php if (!empty($data['consultation'])): ?>
        <button class="button" type="button" data-consultation="consultation">Написать менеджеру</button>
        <?php endif; ?>
        <p class="contact-sheet__note">Обработка обращений — в рабочее время</p>
    </section>
</dialog>
<script type="module" src="/assets/js/mobile-bar.js?v=sheet1"></script>
