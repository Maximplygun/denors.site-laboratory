<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title><?= isset($data['user'])?'Панель управления':'Вход' ?> — Денорс</title><link rel="stylesheet" href="/assets/css/fonts.css"><link rel="stylesheet" href="/assets/css/admin.css?v=ui1"><script type="module" src="/assets/js/admin.js?v=ui1"></script></head>
<body class="admin-body<?= isset($data['user'])?'':' admin-login-body' ?>">
<?php $icon=static fn(string $name):string=>'<svg width="20" height="20" aria-hidden="true"><use href="/assets/images/admin-icons.svg#'.$name.'"></use></svg>'; ?>
<?php if(!isset($data['user'])): ?><?= $data['adminContent'] ?>
<?php else: $newCount=0;foreach($data['adminCounts']['requests']??[] as $summary)$newCount+=(int)($summary['counts']['new']??0); ?>
<a class="admin-skip" href="#admin-main">К содержимому</a>
<?php require dirname(__DIR__).'/components/admin-header.php'; ?>
<div class="admin-workspace"><main class="admin admin--catalog" id="admin-main" tabindex="-1"><?= $data['adminContent'] ?></main></div>
<div id="admin-sidebar-host"><?php require dirname(__DIR__).'/components/admin-sidebar.php'; ?></div>
<dialog class="admin-drawer" id="admin-drawer" aria-labelledby="admin-menu-title"><div class="admin-drawer-panel"><div class="admin-drawer-heading"><h2 id="admin-menu-title">Меню управления</h2><button class="admin-icon-button" type="button" data-modal-close aria-label="Закрыть меню"><?= $icon('close') ?></button></div><div id="admin-mobile-sidebar-host"></div></div></dialog>
<?php require dirname(__DIR__).'/components/admin-mobile-nav.php'; ?>
<?php endif; ?></body></html>
