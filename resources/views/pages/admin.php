<?php if(!isset($data['user'])): require dirname(__DIR__).'/components/admin-login.php'; ?>
<?php elseif($data['denied']??false): ?><h1>Доступ запрещён</h1><p role="alert">Доступ запрещён.</p>
<?php elseif(is_array($data['events']??null)): ?><h1>Журнал безопасности</h1><p class="admin-muted">Последние 50 событий · UTC</p><div class="events"><table><thead><tr><th>Дата</th><th>Событие</th><th>Сотрудник</th></tr></thead><tbody><?php foreach($data['events'] as $event): ?><tr><td><?= $escape($event['created_at']) ?></td><td><?= $escape($event['event']) ?></td><td>#<?= $escape((string)($event['actor_id']??'—')) ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php else: require dirname(__DIR__).'/components/admin-dashboard.php'; endif; ?>
