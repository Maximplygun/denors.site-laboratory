<?php
// One adjacency index and one set of links for both layouts.
$branches = [];
foreach ($data['navigationCategories'] ?? [] as $node) {
    if (!empty($node['original_path'])) $branches[$node['parent_key'] ?? ''][] = $node;
}
$renderBranch = static function (array $nodes, int $depth = 0) use (&$renderBranch, $branches, $escape): void {
    foreach ($nodes as $category):
        $key = $category['key'];
        $name = $escape($category['name']);
        $path = $escape($category['original_path']);
        ?>
        <div class="<?= $depth ? 'catalog-node' : 'catalog-menu__group' ?>">
            <a href="<?= $path ?>"><?= $name ?></a>
            <?php if (!empty($branches[$key])): ?>
                <details class="catalog-branch" name="catalog-level-<?= $escape($category['parent_key'] ?? 'root') ?>">
                    <summary aria-controls="branch-<?= $escape($key) ?>" aria-label="Подкатегории: <?= $name ?>">›</summary>
                    <div class="catalog-children" id="branch-<?= $escape($key) ?>">
                        <?php $renderBranch($branches[$key], $depth + 1); ?>
                    </div>
                </details>
            <?php endif; ?>
        </div>
    <?php endforeach;
};
?>
<details id="header-catalog" class="catalog-menu">
    <summary><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24"><path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z"/></svg>Каталог</summary>
    <div class="catalog-menu__body">
        <a class="catalog-all" href="/shop/">Весь каталог →</a>
        <div class="catalog-roots">
            <?php $roots = $branches[''] ?? [];
            foreach (array_chunk($roots, max(1, (int)ceil(count($roots)/2))) as $column): ?>
                <div class="catalog-column"><?php $renderBranch($column); ?></div>
            <?php endforeach; ?>
        </div>
    </div>
</details>
