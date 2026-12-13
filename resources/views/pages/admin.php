<!doctype html>
<html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>Администрирование — Денорс</title><link rel="stylesheet" href="/assets/css/fonts.css"><link rel="stylesheet" href="/assets/css/admin.css?v=day16"></head>
<body><main class="admin"><h1>Денорс · Администрирование</h1>
<?php if(isset($data['error'])): ?><p class="error" role="alert"><?= $escape($data['error']) ?></p><?php endif; ?>
<?php if(!isset($data['user'])): ?>
<h2>Вход</h2><form action="/admin/login/" method="post"><input type="hidden" name="csrf" value="<?= $escape($data['csrf']) ?>"><label for="email">Электронная почта</label><input id="email" name="email" type="email" maxlength="254" autocomplete="username" required><label for="password">Пароль</label><input id="password" name="password" type="password" maxlength="1024" autocomplete="current-password" required><button>Войти</button></form><p>Доступ предоставляется владельцем. Публичной регистрации нет.</p>
<?php else: ?>
<p><?= $escape($data['user']['email']) ?> · <?= $escape($data['user']['role']) ?></p>
<?php require dirname(__DIR__).'/components/admin-nav.php'; ?>
<?php if($data['denied']??false): ?><p role="alert">Доступ запрещён.</p>
<?php elseif(is_array($data['events']??null)): ?><h2>Журнал безопасности</h2><div class="events"><table><caption>Последние 50 событий, UTC</caption><thead><tr><th>Дата</th><th>Событие</th><th>ID сотрудника</th></tr></thead><tbody><?php foreach($data['events'] as $event): ?><tr><td><?= $escape($event['created_at']) ?></td><td><?= $escape($event['event']) ?></td><td><?= $escape((string)($event['actor_id']??'—')) ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php else: ?><h2>Доступ подтверждён</h2><p><?= ($data['adminContentEnabled']??false)?'Контент доступен через меню. Управление заявками добавляется на следующем этапе.':(($data['adminCatalogEnabled']??false)?'Каталог доступен через меню. Управление страницами и заявками добавляется на следующих этапах.':'Авторизация и проверка прав готовы. Управление товарами, страницами и заявками добавляется на следующих этапах.') ?></p><?php endif; ?>
<form action="/admin/logout/" method="post"><input type="hidden" name="csrf" value="<?= $escape($data['csrf']) ?>"><button>Выйти</button></form>
<?php endif; ?><a href="/">На сайт</a></main></body></html>
