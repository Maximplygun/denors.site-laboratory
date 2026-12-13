# День 18 — редакторы контента

13.12.2026. Владелец сообщил о входе в панель и разрешил следующий день.
Исходный Git чистый: feature/day17-admin-catalog, ff85cb6.
Ветка задачи: feature/day18-admin-content. День 18 IN PROGRESS до staging-приёмки.
Доступ Дня 17 подтверждён сообщением владельца; полная ручная проверка CRUD
не подтверждалась отдельно, поэтому День 17 REVIEW. День 19 не начат.

## Реализовано

- В панели появился раздел «Контент»: страницы, статьи/категории блога, услуги,
  проекты, отзывы, Hero/кнопки и видимость блоков главной.
- Существующие 4 информационные страницы, категория и статья блога редактируются
  по фиксированным source keys. Их пути, slug/иерархия URL, исходная дата и
  изображение статьи, canonical и согласованные 301 не переписываются.
- Для услуг/проектов/отзывов создаются черновики без автоматического SEO-адреса.
  Подтверждённые публикации доступны в соответствующих блоках главной; отзывы
  также на существующей /reviews/. Самостоятельных новых страниц услуг/проектов
  и новых блог-URL нет: они требуют утверждённой карты/материалов.
- Новые блоки главной по умолчанию выключены; пустые блоки не выводятся даже
  при включённой видимости. На главной до 6 материалов каждого вида по порядку.
  На /reviews/ показываются опубликованные отзывы. Реальный опубликованный отзыв снимает признак незаполненной страницы без вымышленного вступления. Звёзды/рейтинги не выдумываются.
- Услуга/проект/отзыв публикуются только после подтверждения данных/прав и указания
  внутреннего источника; у отзыва нужна разрешённая подпись автора. Это подтверждение
  сотрудником, не автоматическая экспертиза документов. Внутренний источник не
  попадает в публичные коллекции/HTML. Материалы и доказательства владельцем пока
  не предоставлены, поэтому фиктивного наполнения/публикаций нет.
- Услуги CMS — информационные карточки с индивидуальным расчётом. Они не добавляют
  новые тарифы/позиции в смету: существующие commerce-сценарии сохранены.
- Hero: текст и подписи двух кнопок, только реальные target enums. Hero сохраняет
  единственный H1; остальные блоки управляются флажками. Произвольные
  href/JavaScript URL запрещены. Действия отключённых модулей или скрытых направлений
  не выводятся, поэтому нет неработающего #solutions. H1 главной остаётся один.
- Сохранение черновика не меняет опубликованный snapshot. Предпросмотр сохранённого
  черновика доступен только авторизованным; он текстовый, не публичная ссылка/WYSIWYG.
  Публикация отдельной кнопкой. Новые черновики могут быть пустыми, публикация — нет.
- «Вернуть исходную версию» снимает CMS-наложение и возвращает конфиг/JSON,
  сохраняя прежний URL/200. «Скрыть материал» убирает карточку, не стирает черновик.
- administrator публикует/скрывает, administrator/editor сохраняют черновики,
  manager только читает. Права/CSRF проверяются на сервере. Сервис повторно
  проверяет active/role под блокировкой, независимо от видимости кнопок.
- Версия формы/409 защищает от потерянных обновлений, в том числе version=0.
  Конфликтная форма не повышает версию автоматически. Есть field errors,
  сохранение введённого текста, CSP без JS и обычный POST/303/GET.

## Хранение и совместимость

ContentRegistry фиксирует существующие страницы/блог и настройки главной;
ContentBlocks преобразует небольшой plain-text формат в те же разделы/блоки,
которые уже использовали InformationPage/BlogCatalog. Формат: ## заголовок,
пустые строки между абзацами, - пункты и 1. нумерация. HTML не исполняется.
27 исходных блоков статьи, включая начала нумерованных списков, проходят
точный encode/parse roundtrip. Лимиты: 60 000 символов, до 200 блоков,
разделы информационной страницы ограничены её прежним контрактом.

ContentStore читает только published snapshots для публичных страниц.
ContentEditor пишет draft/published/version и полный before/after revision атомарно,
с security event. Advisory lock сериализует первые INSERT и конкурентную публикацию.
Таблицы: denors_content_records, denors_content_revisions. Исходные PHP-конфиги,
blog.json, каталог, заказы, сметы и карта URL не меняются из web-форм.
Ключи основаны на относительных адресах: смена APP_URL не теряет привязку контента.

CONTENT_ENABLED=0 и ADMIN_CONTENT_ENABLED=0 по умолчанию. Первый включает чтение
публикаций, второй — редактор. Отключение редактора не снимает публикации при
CONTENT_ENABLED=1. Для полного возврата к исходным файлам можно отключить
CONTENT_ENABLED; записи/черновики не удаляются. Старый код до Дня 18 этот слой
не читает. В backup нужно включать обе таблицы и исходные файлы.
Продакшен по-прежнему запрещён bootstrap; его настройки/WordPress не трогали.

## Проверки

- 16 pure blocks/registry/validation/XSS — PASS.
- 56 local DB/draft/publication/role/preview/URL/visibility — PASS: версии,
  две роли записи/публикации и manager read-only, прямой обход кнопок, CSRF,
  независимость draft/public snapshot, возврат исходного 200, экранирование,
  неизменность URL/дат/медиа/301, доказательства перед публикацией,
  приватность источника, пустые блоки и доступность CTA.
- 16 real Chromium checks — PASS: native login/forms, черновик/предпросмотр,
  публикация по старому URL, отзыв без внутреннего источника, включение блока,
  отсутствие кнопок публикации у editor. На 320/360/390/768/1024/1440 нет
  горизонтального переполнения документа, навигация внутри своего scroll-container.
  Нет runtime JS errors, скриншоты 390/1440 просмотрены.
- SEO-аудит читает опубликованный CMS snapshot и effective contentPending, а также
  реальные флаги commerce/estimate с сессией в памяти (без отправки заявок). Проверен
  реальный CLI аудит во время локальной публикации: заполненная страница перестаёт
  числиться пустой. На исходных данных: 515 страниц, 30 согласованных 301, 3446
  технических проверок, technical_errors=[], 2 live missing и 4 content pending;
  release_ready=false. Это проверка моделей/HTML, не deploy на denors.ru.
- 7 read-only content/schema/source-URL checks — PASS на пустом CMS-хранилище;
  число проверок растёт с записями. Этот тест разрешён на staging, ничего не пишет.
- 45 auth DB, 53 catalog editor DB, 40 catalog readonly, 33 cart DB, 48 estimate DB,
  7340 product DB (452 товара), 1067 category DB — PASS.
- 16 HTTP auth и 19 HTTP cart/estimate — PASS. Остальная PHP/route/content
  регрессия и syntax проверены перед коммитом. PHP lint 141 файлов, Node/Bash syntax,
  15 application, 748 routing, 143 information, 410 blog, 32 day15, 42 cart,
  22 catalog, 22 product, 38 search, 340 categories и 12 SiteUrl — PASS.

Мутирующие CMS DB/browser fixtures строго local + denors_local; после проверки
восстанавливают исходные записи, удаляют свои аккаунты/материалы/revisions.
Security audit оставляется, не стираются параллельные события. Пароли случайны,
не выводятся в консоль/Git, приватные файлы удаляются в finally.
На Timeweb эти мутирующие проверки не запускаются. Деплой не создаёт и не публикует
материалы. Реальные устройства/диктор/Lighthouse/полный аудит Дня 26 ещё остаются.

## Локальная проверка

С приватными local DB параметрами и установленной admin schema:

```bash
php scripts/admin/content-setup.php
php tests/content-blocks.php
php tests/admin-content-database.php
php tests/admin-content-readonly.php
```

CONTENT_ENABLED=1, ADMIN_ENABLED=1, ADMIN_CONTENT_ENABLED=1. Для реального
локального PHP сервера с этими флагами:
`node tests/admin-content-browser.mjs http://127.0.0.1:8119`.
Нужны PHP/Node/установленный Chrome (CHROME_BINARY переопределяет путь), без npm.
Все JSON fixtures/профили/скриншоты находятся в игнорируемом storage/import.

## Обновление Timeweb и приёмка

В локальном Git Bash, по одной строке:

```bash
cd '/d/OneDrive/Documents/ChatGPT/Денорс'
git push -u origin feature/day18-admin-content
bash scripts/admin/content-staging.sh
```

Скрипт использует прежний deploy, установку админки/каталога, затем content schema,
pure/read-only проверки и включает CONTENT_ENABLED/ADMIN_CONTENT_ENABLED последними.
Проверка блока включена в activation до переключения релиза. Учётная запись
владельца и данные сохраняются. В этой задаче push/deploy не выполнялись.

Войти существующим аккаунтом → «Контент» → «Страницы» → «О компании».
Сохранить черновик из подтверждённых данных: публичная страница пока не меняется.
Открыть предпросмотр, проверить текст, затем отдельно опубликовать. URL остаётся
/about_us/. Проверить две вкладки одной формы: вторая устаревшая получает 409.
У editor должна быть только кнопка черновика; manager не должен сохранять POST.
Для услуги/проекта/отзыва сначала заполнить реальные материалы и внутренний
источник, подтвердить права; затем администратор публикует и включает блок
в «Видимость блоков». Проверить отсутствие служебного источника на сайте.
Не публиковать вымышленные отзывы/кейсы ради теста на размещённом сайте.
Hero/кнопки проверять с включёнными каталогом/сметой и со скрытыми направлениями.

## Файлы

- app/Content/{ContentBlocks,ContentRegistry,ContentValidator,ContentStore}.php,
  app/Admin/ContentEditor.php, app/Controllers/AdminContentController.php.
- app/Application.php, bootstrap/app.php, app/Admin/AdminAuth.php, .env.example.
- app/Content/{BlogCatalog,InformationPage}.php, app/Controllers/HomeController.php,
  config/home-content.php, database/schema/admin-content.sql.
- resources/views/pages/{admin-content,admin,home,information,blog}.php,
  components/{admin-nav,content-blocks,content-collection}.php,
  public/assets/css/{admin,content-collections}.css.
- scripts/admin/{content-setup.php,content-staging.sh},
  scripts/import/configure-staging.php, scripts/deploy/activate-staging.sh,
  scripts/audit/seo.php.
- tests/{content-blocks,admin-content-database,admin-content-readonly,
  admin-content-fixture}.php, tests/admin-content-browser.mjs, tests/browser-session.mjs.
- README.md, docs/architecture.md, project-spec.md, requirements-update-2026.md,
  roadmap.md, day17-admin-catalog.md и этот отчёт.


13.12.2026 владелец разрешил переход к [Дню 19](day19-admin-requests.md). Локальный результат сохранён коммитом ddcde24; полная staging-приёмка Дня 18 не подтверждена и автоматически завершённой не считается.
