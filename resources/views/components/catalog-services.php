<?php
$services=array_filter($data['servicePages']??[],static fn($page)=>$page['slug']!=='' && $page['show_menu']);
if ($services): ?>
<section class="catalog-services" aria-labelledby="catalog-services-title">
    <div class="catalog-section-heading"><h2 id="catalog-services-title">Услуги монтажа и сервиса</h2><a href="/uslugi/">Все услуги →</a></div>
    <div class="catalog-services__grid">
        <?php foreach(array_slice($services,0,3) as $service): ?>
        <article>
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="<?= $escape($service['icon']) ?>"/></svg>
            <h3><?= $escape($service['label']) ?></h3>
            <p><?= $escape($service['lead']) ?></p>
            <a href="<?= $escape($service['path']) ?>">Подробнее →</a>
        </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
