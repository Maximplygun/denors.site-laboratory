<?php
$defaults=require dirname(__DIR__,3).'/config/home-content.php';
$homeContent=$data['homeContent']??($defaults+['services'=>[],'projects'=>[],'reviews'=>[]]);$hero=$homeContent['hero'];$layout=$homeContent['layout'];
$targets=['contact'=>'#site-contacts','solutions'=>$layout['solutions']?'#solutions':null,'catalog'=>($data['catalogEnabled']??false)?'/shop/':null,'estimate'=>($data['estimatesEnabled']??false)?'/estimate/':null,'blog'=>'/blog/'];
$topics = ['visit'=>'Выезд специалиста', 'callback'=>'Заказать звонок'];
foreach ($topics as $key => $topic) {
    $targets[$key] = '#site-contacts';
    foreach (($data['contactChannels'] ?? \Denors\Support\ContactChannels::defaults())->channels as $channel) {
        if (!str_starts_with($channel['href'], 'mailto:')) continue;
        $body = $key === 'visit' ? 'Хочу согласовать выезд специалиста. Мой телефон: ' : 'Прошу перезвонить мне по номеру: ';
        $targets[$key] = $channel['href'].'?subject='.rawurlencode($topic).'&body='.rawurlencode($body);
        break;
    }
}
$primary=$targets[$hero['primary_target']]??null;$secondary=$targets[$hero['secondary_target']]??null;
$seo=\Denors\Seo\SeoMetadata::resolve($data,$data['canonical']??'', 'Системы безопасности в Донецке — Денорс','Денорс: системы видеонаблюдения, сигнализации и контроля доступа в Донецке. Продажа оборудования, монтаж и техническое обслуживание.');
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <?php if (!empty($data['canonical'])): ?><link rel="canonical" href="<?= $escape($data['canonical']) ?>"><?php endif; ?>
    <title><?= $escape($seo['title']) ?></title>
    <meta name="description" content="<?= $escape($seo['description']) ?>">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= $escape($seo['title']) ?>">
    <meta property="og:description" content="<?= $escape($seo['overridden']?$seo['description']:'Оборудование, монтаж и техническое обслуживание систем безопасности.') ?>">
    <meta property="og:locale" content="ru_RU">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="<?= $escape($seo['title']) ?>">
    <meta name="twitter:description" content="<?= $escape($seo['overridden']?$seo['description']:'Оборудование, монтаж и техническое обслуживание систем безопасности.') ?>">
    <?php require dirname(__DIR__) . '/components/site-styles.php'; ?>
    <link rel="stylesheet" href="/assets/css/home.css?v=home-shell2">
    <?php if($homeContent['services']||$homeContent['projects']||$homeContent['reviews']): ?><link rel="stylesheet" href="/assets/css/content-collections.css?v=day18"><?php endif; ?>
</head>
<body class="site-page">
    <a class="skip-link" href="#main">К содержимому</a>
    <?php require dirname(__DIR__) . '/components/site-header.php'; ?>
    <main class="home" id="main" tabindex="-1">
        <section class="container home-hero" aria-labelledby="home-title">
            <div class="home-hero__content">
                <p class="eyebrow">Денорс · Донецк</p>
                <h1 id="home-title"><?= $escape($hero['title']) ?><?php if($hero['accent']!==''): ?> <span class="home-hero__accent"><?= $escape($hero['accent']) ?></span><?php endif; ?></h1>
                <p class="home-hero__lead"><?= $escape($hero['lead']) ?></p>
                <div class="home__actions">
                    <?php if($primary!==null): ?><a class="button" href="<?= $escape($primary) ?>"<?php if(isset($topics[$hero['primary_target']])): ?> data-contact-topic="<?= $escape($topics[$hero['primary_target']]) ?>"<?php endif; ?>><?php if($primary==='/estimate/'): ?><svg class="home-icon" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><use href="/assets/images/home-icons.svg#calc"/></svg><?php endif; ?> <?= $escape($hero['primary_label']) ?> <span aria-hidden="true">↗</span></a><?php endif; ?>
                    <?php if($secondary!==null): ?><a class="button button--secondary" href="<?= $escape($secondary) ?>"<?php if(isset($topics[$hero['secondary_target']])): ?> data-contact-topic="<?= $escape($topics[$hero['secondary_target']]) ?>"<?php endif; ?>><?= $escape($hero['secondary_label']) ?></a><?php endif; ?>
                </div>
                <p class="home-hero__note"><?php if(($data['catalogEnabled']??false) && !in_array('/shop/', [$primary,$secondary], true)): ?><a href="/shop/">Каталог оборудования →</a><?php else: ?><a href="#site-contacts" data-contact-topic="">Обсудить задачу с менеджером →</a><?php endif; ?></p>
            </div>
            <div class="home-hero__visual">
                <span class="home-hero__visual-label">Безопасность в деталях</span>
                <img src="/assets/images/security-system.svg?v=indigo" alt="" width="640" height="520" fetchpriority="high">
                <div class="home-hero__visual-caption"><span>Оборудование</span><span>Монтаж</span><span>Обслуживание</span></div>
            </div>
        </section>
        <?php if($layout['solutions']): ?><section class="container home-section" id="solutions" aria-labelledby="solutions-title" tabindex="-1">
            <div class="home-section__heading">
                <div class="stack">
                    <p class="eyebrow muted">Направления</p>
                    <h2 id="solutions-title">Направления безопасности</h2>
                </div>
                <p class="home-section__intro">От наблюдения за объектом до управления доступом — выбираем решение под задачу.</p>
            </div>
            <div class="home-solutions">
                <article class="home-solution stack">
                    <svg class="home-icon" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><use href="/assets/images/home-icons.svg#camera"/></svg>
                    <h3>Видеонаблюдение</h3><?php foreach ($data['navigationCategories'] ?? [] as $category): if ($category['name'] !== 'Системы видеонаблюдения' || !$category['original_path']) continue; ?><a class="solution-link" href="<?= $escape($category['original_path']) ?>">В раздел →</a><?php break; endforeach; ?>
                    <p class="muted">Видеокамеры и регистраторы для наблюдения за помещениями и территорией.</p>
                </article>
                <article class="home-solution stack">
                    <svg class="home-icon" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><use href="/assets/images/home-icons.svg#alarm"/></svg>
                    <h3>Охранная и пожарная сигнализация</h3><?php foreach ($data['navigationCategories'] ?? [] as $category): if ($category['name'] !== 'Системы охранно-пожарной сигнализации (ОПС)' || !$category['original_path']) continue; ?><a class="solution-link" href="<?= $escape($category['original_path']) ?>">В раздел →</a><?php break; endforeach; ?>
                    <p class="muted">Извещатели и оповещатели для обнаружения угроз и передачи сигнала.</p>
                </article>
                <article class="home-solution stack">
                    <svg class="home-icon" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><use href="/assets/images/home-icons.svg#access"/></svg>
                    <h3>Контроль доступа</h3><?php foreach ($data['navigationCategories'] ?? [] as $category): if ($category['name'] !== 'Системы контроля и управления доступом' || !$category['original_path']) continue; ?><a class="solution-link" href="<?= $escape($category['original_path']) ?>">В раздел →</a><?php break; endforeach; ?>
                    <p class="muted">Контроллеры, считыватели и замки для управления входом на объект.</p>
                </article>
                <article class="home-solution stack">
                    <svg class="home-icon" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><use href="/assets/images/home-icons.svg#intercom"/></svg>
                    <h3>Домофония</h3><?php foreach ($data['navigationCategories'] ?? [] as $category): if ($category['name'] !== 'Домофоны' || !$category['original_path']) continue; ?><a class="solution-link" href="<?= $escape($category['original_path']) ?>">В раздел →</a><?php break; endforeach; ?>
                    <p class="muted">Вызывные панели и мониторы для связи с посетителями.</p>
                </article>
            </div>
            <?php if($data['catalogEnabled']??false): ?><a class="all-equipment" href="/shop/">Весь каталог оборудования →</a><?php endif; ?>
        </section>
        <?php endif; ?>
        <?php if($layout['service']): ?><section class="home-service" aria-labelledby="services-title">
            <div class="container home-service__inner">
                <div class="home-service__intro stack">
                    <p class="eyebrow">Оборудование и услуги</p>
                    <h2 id="services-title">Система работает,<br>когда продуманы детали.</h2>
                    <p>ООО «ДЕНОРС» занимается техническим обеспечением безопасности объектов:
                        поставкой оборудования, установкой и обслуживанием систем.</p>
                    <?php if($data['estimatesEnabled']??false): ?><a class="button estimate-action" href="/estimate/">Рассчитать стоимость →</a><?php endif; ?>
                    <a class="home-service__link" href="#site-contacts" data-contact-topic="">Получить консультацию <span aria-hidden="true">↗</span></a>
                </div>
                <ol class="home-service__list" role="list">
                    <li><span aria-hidden="true">01</span><svg class="home-icon" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><use href="/assets/images/home-icons.svg#camera"/></svg><div><h3>Оборудование</h3><p>Подбор компонентов системы с учётом задач объекта.</p></div></li>
                    <li><span aria-hidden="true">02</span><svg class="home-icon" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><use href="/assets/images/home-icons.svg#access"/></svg><div><h3>Монтаж и настройка</h3><p>Установка и подготовка оборудования к работе.</p></div></li>
                    <li><span aria-hidden="true">03</span><svg class="home-icon" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><use href="/assets/images/home-icons.svg#alarm"/></svg><div><h3>Техническое обслуживание</h3><p>Поддержка установленных систем безопасности.</p></div></li>
                </ol>
            </div>
        </section>
        <?php endif; ?>
        <?php foreach(['services'=>['service','Услуги'],'projects'=>['project','Проекты'],'reviews'=>['review','Отзывы клиентов']] as $key=>[$kind,$heading]): if(!$layout[$key]||!$homeContent[$key])continue; ?>
        <section class="container home-section" aria-labelledby="home-content-<?= $key ?>"><h2 id="home-content-<?= $key ?>"><?= $escape($heading) ?></h2><div class="content-collection"><?php $data['contentItems']=$homeContent[$key];$data['collectionKind']=$kind;require dirname(__DIR__).'/components/content-collection.php'; ?></div></section>
        <?php endforeach; ?>
        <?php if($layout['contact']): ?><section class="container home-section" aria-labelledby="contact-prompt-title">
            <div class="home-contact">
                <div class="stack"><p class="eyebrow muted">Начнём с вашей задачи</p>
                    <h2 id="contact-prompt-title">Рассчитайте стоимость вашей системы безопасности</h2>
                    <p class="muted">Выберите оборудование и услуги для ориентировочной сметы.</p>
                </div>
                <?php if($data['estimatesEnabled']??false): ?><a class="button estimate-action" href="/estimate/"><svg class="home-icon" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><use href="/assets/images/home-icons.svg#calc"/></svg> Рассчитать смету</a><?php endif; ?>
                <a class="button button--secondary" href="#site-contacts" data-contact-topic="">Связаться с менеджером <span aria-hidden="true">↗</span></a>
            </div>
        </section>
        <?php endif; ?>
    <?php require dirname(__DIR__).'/components/seo-content.php'; ?>
</main>
    <?php require dirname(__DIR__) . '/components/site-footer.php'; ?>
<script type="module" src="/assets/js/home-motion.js"></script>
</body>
</html>
