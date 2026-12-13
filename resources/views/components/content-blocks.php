<?php
$blocks=$data['contentBlocks']??[];$level=max(2,min(4,(int)($data['contentHeadingLevel']??2)));
foreach($blocks as $block): ?>
<?php if($block['type']==='heading'): ?><h<?= $level ?>><?= $escape($block['text']) ?></h<?= $level ?>>
<?php elseif($block['type']==='paragraph'): ?><p><?= $escape($block['text']) ?></p>
<?php elseif(in_array($block['type'],['ul','ol'],true)): $tag=$block['type']; ?><<?= $tag ?> <?= $tag==='ol'?'start="'.(int)($block['start']??1).'"':'' ?>><?php foreach($block['items'] as $item): ?><li><?= $escape($item) ?></li><?php endforeach; ?></<?= $tag ?>>
<?php endif; ?>
<?php endforeach; ?>
