<?php
$screens=['cart'=>['Корзина','cart-body'],'checkout'=>['Оформление тестовой заявки','checkout-body'],'receipt'=>['Тестовая заявка сохранена','receipt-body']];
[$heading,$component]=$screens[$data['screen']]??throw new InvalidArgumentException('Invalid commerce screen.');
?>
<!doctype html>
<html lang="ru"><head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow"><title><?= $escape($heading) ?> — Денорс</title>
    <?php require dirname(__DIR__).'/components/site-styles.php'; ?>
    <link rel="stylesheet" href="/assets/css/commerce.css?v=day12">
</head><body class="site-page">
<a class="skip-link" href="#main">К содержимому</a>
<?php require dirname(__DIR__).'/components/site-header.php'; ?>
<main class="container commerce stack" id="main" tabindex="-1">
    <h1><?= $escape($heading) ?></h1>
    <p class="muted">Тестовый режим: заявка не отправляется компании, оплата недоступна. Для проверки используйте тестовые контактные данные.</p>
    <?php if(isset($data['error'])): ?><div class="commerce__error" role="alert"><?= $escape($data['error']) ?></div><?php endif; ?>
    <?php require dirname(__DIR__).'/components/'.$component.'.php'; ?>
</main>
<?php require dirname(__DIR__).'/components/site-footer.php'; ?>
</body></html>
