<?php
$nodes = $data['categories'] ?? [];
$children = [];
foreach ($nodes as $node) $children[$node['parent_key'] ?? 'root'][] = $node;
$render = static function (string $parent) use (&$render, $children, $escape, $data): void {
    echo '<ul>';
    foreach ($children[$parent] ?? [] as $node) {
        echo '<li>';
        if(isset($data['categoryAction']))echo '<a href="',$escape(\Denors\Catalog\CategoryLink::href($node,$data['categoryAction'])),'">',$escape($node['name']),'</a>';
        else echo $escape($node['name']);
        if (isset($children[$node['key']])) $render($node['key']);
        echo '</li>';
    }
    echo '</ul>';
};
?>
<details class="search__empty"><summary>Категории и подкатегории: <?= count($nodes) ?></summary><?php $render('root'); ?></details>
