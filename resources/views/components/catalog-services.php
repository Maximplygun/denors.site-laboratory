<?php if($selectedCategory):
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
<?php endif; return; endif; ?>
<section class="catalog-services" aria-labelledby="catalog-services-title"><div class="catalog-section-heading"><div><h2 id="catalog-services-title"><?= $escape($isLanding?'Услуги Денорс':$serviceCopy['maintenance']['title']) ?></h2><p class="muted">От подбора оборудования до обслуживания систем безопасности</p></div></div><div class="catalog-services__grid">
<article><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h14v10H3z M17 10l5-3v9l-5-3M10 16v5H5"/></svg><h3>Монтаж оборудования</h3><p>Подбор оборудования и ориентировочный расчёт монтажных работ для вашего объекта.</p><a href="<?= $escape(($data['estimatesEnabled']??false)?$installationHref:'#site-contacts') ?>"<?= ($data['estimatesEnabled']??false)?' data-catalog-estimate':' data-consultation="service_question" data-service="installation"' ?>><?= ($data['estimatesEnabled']??false)?'Рассчитать монтаж':'Обсудить монтаж' ?> →</a></article>
<article><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true"><path d="M12 2l9 4v6q0 6-9 10-9-4-9-10V6z M8 12l3 3 5-6"/></svg><h3>Техническое обслуживание</h3><p>Свяжитесь с менеджером, чтобы уточнить состав установленной системы и перечень работ.</p><a href="<?= $escape($maintenanceHref) ?>" data-consultation="service_question" data-service="maintenance">Обсудить обслуживание →</a></article>
<article><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h18v13H9l-6 5z M7 9h10M7 13h6"/></svg><h3>Помощь в подборе</h3><p>Обсудим задачи объекта и поможем выбрать оборудование систем безопасности.</p><a href="#site-contacts" data-consultation="consultation">Получить консультацию →</a></article></div></section>
