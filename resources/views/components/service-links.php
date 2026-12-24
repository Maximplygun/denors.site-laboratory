<?php
$links = $data['servicePages'] ?? \Denors\Content\ServiceCatalog::pages();
$rootPath = \Denors\Content\ServiceCatalog::ROOT;
foreach ([$rootPath=>$links[$rootPath]] + $links as $href=>$link):
    if ($link['slug'] && !$link['show_menu']) continue;
    $label = $compactLabels && $link['slug']==='proektirovanie-sistem' ? 'Проектирование' : $link['label'];
?>
<a href="<?= $escape($href) ?>"<?= ($data['servicePage']['path']??null)===$href?' aria-current="page"':'' ?>><?= $escape($label) ?></a>
<?php endforeach; ?>
