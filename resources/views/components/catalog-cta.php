<section class="catalog-cta catalog-cta--wide" aria-labelledby="catalog-cta-title">
<div>
<p class="catalog-kicker">Денорс · оборудование и услуги</p>
<h2 id="catalog-cta-title">
Подберём оборудование и рассчитаем монтаж
</h2>
<p>
Расскажите о вашем объекте. Подготовим ориентировочную смету оборудования и необходимых работ.
</p>
<div class="catalog-cta__actions">
<?php if($data['estimatesEnabled']??false): ?>
<a class="button catalog-cta__primary" href="<?= $escape($installationHref) ?>" data-catalog-estimate>
<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
<rect x="4" y="2" width="16" height="20" rx="3"/>
<path d="M7 7h10M7 12h2m2 0h2m2 0h2M7 17h2m2 0h2m2 0h2"/>
</svg>Рассчитать смету</a>
<?php endif; ?>
<a class="button catalog-cta__secondary" href="#site-contacts" data-consultation="consultation" data-category-name="<?= $escape($selectedCategory['name']??'') ?>" >Получить консультацию</a>
</div>
</div>
<?php require __DIR__.'/catalog-security.svg'; ?>
</section>
