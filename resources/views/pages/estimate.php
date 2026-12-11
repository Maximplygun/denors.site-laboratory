<?php
use Denors\Commerce\Cart;
$receipt=$data['receipt']??null;
$data['estimatePage']=true;
$values=$data['values']??[]; $errors=$data['fieldErrors']??[];
$value=static fn(string $key):string=>is_string($values[$key]??null)?$values[$key]:'';
$heading=$receipt?'Тестовая смета сохранена':'Ориентировочная смета';
?>
<!doctype html>
<html lang="ru"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow"><title><?= $escape($heading) ?> — Денорс</title>
<?php require dirname(__DIR__).'/components/site-styles.php'; ?>
<link rel="stylesheet" href="/assets/css/commerce.css?v=day15">
</head><body class="site-page">
<a class="skip-link" href="#main">К содержимому</a>
<?php require dirname(__DIR__).'/components/site-header.php'; ?>
<main class="container commerce estimate stack" id="main" tabindex="-1">
<h1><?= $escape($heading) ?></h1>
<?php require dirname(__DIR__).'/components/estimate-body.php'; ?>
</main>
<?php require dirname(__DIR__).'/components/site-footer.php'; ?>
</body></html>
