<?php $channels=($data['contactChannels']??\Denors\Support\ContactChannels::defaults())->channels; ?>
<?php foreach($channels as $channel): ?>
<a href="<?= $escape($channel['href']) ?>" <?= str_starts_with($channel['href'],'tel:')?'class="site-footer__phone"':'' ?> <?= str_starts_with($channel['href'],'https:')?'rel="noopener noreferrer"':'' ?>><?= $escape($channel['label']) ?></a>
<?php endforeach; ?>
