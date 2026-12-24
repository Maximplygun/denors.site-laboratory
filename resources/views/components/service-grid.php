<div class="service-grid">
    <?php foreach ($data['servicePages'] as $card):
        if (!$card['slug'] || $card['path']===$item['path']) continue; ?>
    <a class="service-card" href="<?= $escape($card['path']) ?>">
        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="<?= $escape($card['icon']) ?>"/></svg>
        <strong><?= $escape($card['title']) ?></strong>
        <span class="muted"><?= $escape($card['lead']) ?></span>
        <span>Подробнее →</span>
    </a>
    <?php endforeach; ?>
</div>
