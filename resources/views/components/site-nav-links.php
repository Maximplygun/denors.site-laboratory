<a class="site-header__link drawer-home" href="/">Главная</a>
<?php if ($data['catalogEnabled'] ?? false): ?><a class="site-header__link" href="/shop/">Каталог</a>
<details class="catalog-menu"><summary aria-label="Разделы каталога">▾</summary><div class="catalog-menu__body">
<?php foreach ($data['navigationCategories'] ?? [] as $rootCategory): if ($rootCategory['parent_key'] || !$rootCategory['original_path']) continue; ?>
<div class="catalog-menu__group">
    <a href="<?= $escape($rootCategory['original_path']) ?>"><?= $escape($rootCategory['name']) ?></a>
    <?php $children=array_filter($data['navigationCategories'], static fn($row)=>$row['parent_key']===$rootCategory['key'] && $row['original_path']); ?>
    <?php if ($children): ?>
    <details class="catalog-branch"><summary aria-label="<?= $escape('Подкатегории: '.$rootCategory['name']) ?>">›</summary>
        <div class="catalog-children"><strong><?= $escape($rootCategory['name']) ?></strong>
            <?php foreach ($children as $child): ?><a href="<?= $escape($child['original_path']) ?>"><?= $escape($child['name']) ?></a><?php endforeach; ?>
        </div>
    </details>
    <?php endif; ?>
</div>
<?php endforeach; ?><a href="/shop/">Все категории →</a></div></details><?php endif; ?>
<?php if ($data['estimatesEnabled'] ?? false): ?><a class="site-header__link" href="/estimate/">Рассчитать смету</a><?php endif; ?>
<a class="site-header__link" href="#site-contacts">Связаться</a>
<?php foreach (($data['contactChannels']??\Denors\Support\ContactChannels::defaults())->channels as $channel): if (!str_starts_with($channel['href'],'tel:')) continue; ?><a class="shell-phone" href="<?= $escape($channel['href']) ?>"><?= $escape($channel['label']) ?></a><?php break; endforeach; ?>
