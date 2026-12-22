<?php $channels=($data['contactChannels']??\Denors\Support\ContactChannels::defaults())->channels; ?>
<?php foreach($channels as $channel): ?>
<a href="<?= $escape($channel['href']) ?>" <?= str_starts_with($channel['href'],'tel:')?'class="site-footer__phone"':'' ?> <?= str_starts_with($channel['href'],'https:')?'rel="noopener noreferrer"':'' ?>><?php if (str_starts_with($channel['href'],'https:')): ?><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M21 11a9 9 0 0 1-13 8l-5 2 1-6a9 9 0 1 1 17-4Z"/><path d="M8 10h8m-8 4h5"/></svg> <?php endif; ?><?= $escape($channel['label']) ?></a>
<?php endforeach; ?>
