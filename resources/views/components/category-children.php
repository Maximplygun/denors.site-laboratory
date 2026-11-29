<?php if (!empty($data['subcategories'])): ?>
<section class="search__subcategories" aria-labelledby="category-children-title">
    <h2 id="category-children-title">Подкатегории</h2>
    <ul class="search__grid" role="list">
        <?php foreach ($data['subcategories'] as $child): ?>
            <li class="search__item"><a class="search__subcategory-link" href="<?= $escape(\Denors\Catalog\CategoryLink::href($child,$data['categoryAction'])) ?>">
                <?php if (!empty($child['image_path'])): ?><img class="search__subcategory-image" src="<?= $escape($child['image_path']) ?>" alt="" width="160" height="120" loading="lazy"><?php endif; ?>
                <span><?= $escape($child['name']) ?></span>
            </a></li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>
