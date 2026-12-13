<?php foreach($data['contentItems']??[] as $item): ?>
<article class="content-card stack"><h3><?= $escape($item['title']) ?></h3>
<?php if(($item['author']??'')!==''): ?><p class="muted"><?= $escape($item['author']) ?></p><?php endif; ?>
<?php $data['contentBlocks']=$item['blocks'];$data['contentHeadingLevel']=4;require __DIR__.'/content-blocks.php'; ?>
<?php if(($data['collectionKind']??'')==='service'): ?><p class="muted">Стоимость рассчитывается индивидуально.</p><a href="#site-contacts">Обсудить задачу</a><?php endif; ?>
</article>
<?php endforeach; ?>
