# Каталог /shop/ — внеплановая доработка

## 1. Интерфейс и функции

Используется действующий шаблон pages/search.php. На витрине остался поиск .shell-search с нативной очисткой поля type=search и заполнением q. В выдаче сохранены фильтры, сортировка и пагинация. Карточка использует растянутую ссылку и отдельные ссылки детей поверх неё. Два слоя тени, переходы карточки 240 мс, изображения 320 мс, стрелки 200 мс. Сетка 4/3/2/1, на телефоне до двух дочерних ссылок, на широком экране до четырёх. Для остальных подразделов есть переход на страницу родителя.

Вместо подстановки первой фотографии баннер использует прозрачный SVG со щитом, камерой, датчиком и калькулятором. При попадании в область просмотра один раз проявляется щит и прорисовываются линии. Без JS и при reduced motion иллюстрация статична. Смета открывается с монтажом, консультация использует общую форму. Исходные фото сохранены. Снимки и отчёт Lighthouse находятся локально в storage/import, в релиз не входят.

## 2. Состояние локального каталога

54 категории, 17 корневых, 14 карточек, 33 непустых дочерних раздела. Семь пустых узлов, включая служебный. Среди 452 товаров в пакете нет товаров без привязок. Только в служебном разделе — 0.

В базе текущего импорта находятся публичные товары, отдельного поля статуса публикации нет. Остаток и цена не влияют на видимость. Привязки и опубликованные изменения учитываются по уникальным ID с потомками, без SQL на каждую карточку. Обзор строится один раз за запрос приложения. Постоянный кеш не вводился. Админка и маршруты используют полное дерево. Порядок и исключение misc задают стабильные ключи в config/catalog-order.php.

| Пустой раздел | Путь |
|---|---|
| Аварийные оповещатели | /opoveshateli/ |
| Авторегистраторы | /avtoregistratori/ |
| Без категории | /product-category/misc/ |
| Идентификаторы | /dostup_system/identificatori/ |
| Микрофоны | /video/microphone/ |
| МФУ | /product-category/ofisnaya-tehnika/mfu/ |
| Принтеры | /product-category/ofisnaya-tehnika/printery/ |

Все семь URL локально отвечают 200 с собственным canonical и тестовым noindex. Для каждого до выпуска проверить показы и внешние ссылки в Яндекс Вебмастере и Search Console. Для временно пустых сохранить адрес и полезное описание, при окончательном закрытии рассматривать перенаправление только на точный аналог. Для misc сначала подтвердить отсутствие ценного трафика. Массовые изменения исключены.

- Фото и основное описание отсутствуют только у «Без категории». Для обновления предметных фотографий в первую очередь рассмотреть «Системы видеонаблюдения» (поля вокруг группы устройств) и «Системы охранно-пожарной сигнализации (ОПС)» (сюжетное изображение).
- Нет собственного Title у 8 категорий — Аккумуляторы, Без категории, Блоки бесперебойного питания, Блоки питания 12В, Вызывные панели, Коммутаторы (свитч, POE), Мониторы видеодомофонов, Шлагбаумы.
- Нет собственного Description у 10 категорий — Аккумуляторы, Без категории, Беспроводная сигнализация, Блоки бесперебойного питания, Блоки питания 12В, Вызывные панели, Коммутаторы (свитч, POE), Компоненты СКС, Мониторы видеодомофонов, Оповещатели.

## 3. SEO

| Элемент | Было | Стало | Проверка |
|---|---|---|---|
| Title | Каталог оборудования — Денорс | Региональный заголовок | HTML |
| Description | Без шаблона | Описание каталога и услуг | HTML |
| H1 | Каталог оборудования | Сохранён один | DOM |
| H2, H3 | Разделы и услуги | Добавлен блок подбора, H3 карточек сохранены | DOM |
| Canonical | Первая выдача совпадала с витриной | Отдельные /shop/ и /shop/?page=1 | GET |
| Robots | noindex, nofollow | Сохранено | HTML |
| Open Graph | Только при переопределении | URL, заголовок, описание, locale, PNG 1200×630 | HTML |
| Twitter Cards | Неполные | summary_large_image с alt | HTML |
| BreadcrumbList | Отдельный блок | Связан с CollectionPage | JSON |
| CollectionPage | Нет | Основная страница каталога | JSON |
| ItemList | Нет | 14 ссылок в порядке карточек | DOM и JSON |
| Organization | Нет в каталоге | Данные компании и контакты, отдельного утверждённого файла логотипа нет | JSON |
| WebSite | Нет | Ссылка на издателя | JSON |
| sitemap.xml | Нет маршрута | Без изменений | 404 локально |
| robots.txt | Disallow: / | Сохранён | Файл |
| Alt | Название категории | Сохранено, декор исключён | HTML |
| Перелинковка | Все категории | Только наполненные в навигации | БД и Chrome |
| Пагинация | HTML-ссылки | Страницы 1 и 2 имеют свои canonical | GET |
| Дубли | Фильтры вели на витрину | Поиск, цена и сортировка ведут на соответствующую страницу товарной выдачи. UTM и add-to-cart без иных параметров ведут на витрину | GET |
| Скорость | Нет сопоставимого замера до работ | Lighthouse mobile 92, LCP 3,19 с, CLS 0, TBT 0 мс | Цель LCP 2,5 с не достигнута. INP требует данных посетителей |

Проверено локально. Lighthouse Accessibility 100, Best Practices 100, SEO 69 при запрете индексации. Индексация поисковиками и валидаторы внешних платформ не проверялись. Сохранён приоритет опубликованных SEO-полей. Вне каталога остаются два известных расхождения /delivery/ и /privacy-policy/.

### HTML и JSON-LD

Локальный рендер с APP_URL тестового домена. JSON отформатирован для чтения.

```html
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Оборудование систем безопасности в Донецке | Денорс</title>
    <meta name="description" content="Подберите оборудование для видеонаблюдения, сигнализации и контроля доступа в Донецке и ДНР. Поможем с выбором, монтажом и расчётом стоимости системы безопасности.">    <link rel="canonical" href="https://denors.site-laboratory.ru/shop/">    <link rel="icon" href="/assets/images/catalog-mark.svg" type="image/svg+xml">
<meta property="og:type" content="website">
<meta property="og:url" content="https://denors.site-laboratory.ru/shop/">
<meta property="og:site_name" content="Денорс">
<meta property="og:locale" content="ru_RU">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<meta property="og:title" content="Каталог оборудования систем безопасности — Денорс">
<meta name="twitter:title" content="Каталог оборудования систем безопасности — Денорс">
<meta property="og:description" content="Подберите оборудование для видеонаблюдения, сигнализации и контроля доступа в Донецке и ДНР. Поможем с выбором, монтажом и расчётом стоимости системы безопасности.">
<meta name="twitter:description" content="Подберите оборудование для видеонаблюдения, сигнализации и контроля доступа в Донецке и ДНР. Поможем с выбором, монтажом и расчётом стоимости системы безопасности.">
<meta property="og:image" content="https://denors.site-laboratory.ru/assets/images/catalog-social.png">
<meta name="twitter:image" content="https://denors.site-laboratory.ru/assets/images/catalog-social.png">
<meta property="og:image:alt" content="Денорс — оборудование систем безопасности">
<meta name="twitter:image:alt" content="Денорс — оборудование систем безопасности">
<script type="application/ld+json">{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "Organization",
      "@id": "https://denors.site-laboratory.ru/#organization",
      "name": "Денорс",
      "legalName": "ООО «ДЕНОРС»",
      "url": "https://denors.site-laboratory.ru/",
      "address": "ДНР, г. Донецк, ул. Университетская, 28",
      "telephone": [
        "+79493731846",
        "+79493731818"
      ],
      "email": "sale@denors.ru"
    },
    {
      "@type": "WebSite",
      "@id": "https://denors.site-laboratory.ru/#website",
      "url": "https://denors.site-laboratory.ru/",
      "name": "Денорс",
      "inLanguage": "ru-RU",
      "publisher": {
        "@id": "https://denors.site-laboratory.ru/#organization"
      }
    },
    {
      "@type": "BreadcrumbList",
      "@id": "https://denors.site-laboratory.ru/shop/#breadcrumbs",
      "itemListElement": [
        {
          "@type": "ListItem",
          "position": 1,
          "name": "Главная",
          "item": "https://denors.site-laboratory.ru/"
        },
        {
          "@type": "ListItem",
          "position": 2,
          "name": "Каталог оборудования",
          "item": "https://denors.site-laboratory.ru/shop/"
        }
      ]
    },
    {
      "@type": "CollectionPage",
      "@id": "https://denors.site-laboratory.ru/shop/#catalog",
      "name": "Оборудование систем безопасности в Донецке | Денорс",
      "url": "https://denors.site-laboratory.ru/shop/",
      "description": "Подберите оборудование для видеонаблюдения, сигнализации и контроля доступа в Донецке и ДНР. Поможем с выбором, монтажом и расчётом стоимости системы безопасности.",
      "inLanguage": "ru-RU",
      "isPartOf": {
        "@id": "https://denors.site-laboratory.ru/#website"
      },
      "breadcrumb": {
        "@id": "https://denors.site-laboratory.ru/shop/#breadcrumbs"
      },
      "mainEntity": {
        "@id": "https://denors.site-laboratory.ru/shop/#categories"
      }
    },
    {
      "@type": "ItemList",
      "@id": "https://denors.site-laboratory.ru/shop/#categories",
      "numberOfItems": 14,
      "itemListElement": [
        {
          "@type": "ListItem",
          "position": 1,
          "name": "Системы видеонаблюдения",
          "url": "https://denors.site-laboratory.ru/video/"
        },
        {
          "@type": "ListItem",
          "position": 2,
          "name": "Системы охранно-пожарной сигнализации (ОПС)",
          "url": "https://denors.site-laboratory.ru/okhrannopozharnaya-signalizatsiya/"
        },
        {
          "@type": "ListItem",
          "position": 3,
          "name": "Системы контроля и управления доступом",
          "url": "https://denors.site-laboratory.ru/dostup_system/"
        },
        {
          "@type": "ListItem",
          "position": 4,
          "name": "Домофоны",
          "url": "https://denors.site-laboratory.ru/domofoni/"
        },
        {
          "@type": "ListItem",
          "position": 5,
          "name": "Источники питания",
          "url": "https://denors.site-laboratory.ru/istochniki-pitanija/"
        },
        {
          "@type": "ListItem",
          "position": 6,
          "name": "Сетевое оборудование",
          "url": "https://denors.site-laboratory.ru/setevoe/"
        },
        {
          "@type": "ListItem",
          "position": 7,
          "name": "Сирены",
          "url": "https://denors.site-laboratory.ru/sireny/"
        },
        {
          "@type": "ListItem",
          "position": 8,
          "name": "Модули пожаротушения",
          "url": "https://denors.site-laboratory.ru/modules_pogarotusheniya/"
        },
        {
          "@type": "ListItem",
          "position": 9,
          "name": "Двери противопожарные",
          "url": "https://denors.site-laboratory.ru/dveri_protivopogarnie/"
        },
        {
          "@type": "ListItem",
          "position": 10,
          "name": "Оснащение учебных учреждений",
          "url": "https://denors.site-laboratory.ru/osnashenie_uchebnyh_uchregdeniy/"
        },
        {
          "@type": "ListItem",
          "position": 11,
          "name": "Расходные материалы",
          "url": "https://denors.site-laboratory.ru/kabel-korob/"
        },
        {
          "@type": "ListItem",
          "position": 12,
          "name": "Электротехническое оборудование",
          "url": "https://denors.site-laboratory.ru/elektrotehnicheskoe-oborudovanie/"
        },
        {
          "@type": "ListItem",
          "position": 13,
          "name": "Офисная техника",
          "url": "https://denors.site-laboratory.ru/ofisnaya-tehnika/"
        },
        {
          "@type": "ListItem",
          "position": 14,
          "name": "Техника для дома",
          "url": "https://denors.site-laboratory.ru/tehnika_dla_doma/"
        }
      ]
    }
  ]
}</script>
    <link rel="preload" href="/assets/fonts/onest-variable.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/assets/css/fonts.css?v=day27">
<link rel="stylesheet" href="/assets/css/tokens.css?v=home-shell2">
<link rel="stylesheet" href="/assets/css/base.css?v=catalog-ui1">
<link rel="stylesheet" href="/assets/css/components.css?v=cta1">
<link rel="stylesheet" href="/assets/css/site-shell.css?v=cta1">
<link rel="stylesheet" href="/assets/css/mobile-navigation.css?v=ux2">
<link rel="stylesheet" href="/assets/css/catalog-menu.css?v=ux2">

<link rel="stylesheet" href="/assets/css/mobile-bar.css?v=day27">
<link rel="stylesheet" href="/assets/css/estimate-modal.css?v=estimate-responsive2">    <link rel="stylesheet" href="/assets/css/search.css?v=shop2">
</head>
```
