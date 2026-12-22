<span class="shell-location">
    <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
    <?= \Denors\Support\ContactChannels::ADDRESS ?>
</span>
<span class="shell-hours">
    <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 6v6l4 2"/></svg>
    <?php [$weekday,$weekend]=array_values(\Denors\Support\ContactChannels::HOURS); ?>
    Пн–Пт <?= $weekday ?><?php if (!$compactContacts): ?> · Сб–Вс <?= mb_strtolower($weekend) ?><?php endif; ?>
</span>
<?php if (!$compactContacts) require __DIR__.'/contact-links.php'; ?>
