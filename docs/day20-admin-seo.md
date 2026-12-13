# День 20 — SEO-панель существующих страниц

13.12.2026. Владелец разрешил следующий день. До изменений: чистый Git,
feature/day19-admin-requests, HEAD 1d383a0. Проверены спецификация, roadmap,
MASTER/Cursor rules и связи каталога/контента/шаблонов/SEO-аудита.
Рабочая ветка feature/day20-admin-seo. Полная staging-приёмка Дня 19 не подтверждена,
он не закрывается автоматически. День 21 не начат этой задачей.

## Объём и решения

- /admin/seo/: 515 существующих страниц — главная/магазин/информационные страницы,
  452 товара, 54 категории, блог/его категория/статья. Реестр собирается из
  существующих источников, включая опубликованные изменения CMS и ручной каталог.
  Неизвестные/отложенные/служебные URL не становятся страницами через SEO-панель.
- Фильтр раздела, поиск по названию/пути, только замечания, 25 строк на страницу.
  Панель показывает отсутствующие и повторяющиеся Title/Description. Исходные
  метаданные не переписываются автоматически. Уже существующие замечания остаются
  видимыми; повторный импорт или правка CMS могут потребовать новой сверки.
- Title, Description, дополнительный SEO-текст: отдельные черновик/публикация,
  защищённый предпросмотр, возврат исходных метаданных, история последних 50 правок.
  Полные before/after сохраняются в БД с автором/UTC/действием.
- Administrator/editor читают SEO и сохраняют черновик. Только administrator
  публикует/возвращает исходные данные. Manager получает 403. Гость — 303 на вход,
  выключенный модуль — 404. Права проверяются контроллером и сервисом в транзакции
  по актуальным active/role. Все POST требуют CSRF.
- Публикация требует непустых уникальных Title и Description. Проверяется
  нормализованный регистр/пробелы относительно эффективных метаданных других
  зарегистрированных страниц. Сохранение черновика не меняет сайт.
  SEO-записи сериализованы именованным lock; устаревшая версия формы — 409.
- SEO-текст: существующий формат ContentBlocks (абзацы/подзаголовки/списки),
  экранированный серверный HTML. Произвольный HTML/JS не исполняется.
  H1 основного контента не меняется. На странице остаётся один H1.
- Подключены пять существующих шаблонов: home/information/product/search/blog.
  При отсутствии публикации прежние метаданные сохраняются. После публикации
  Title/Description согласованы с OG/Twitter. Изображения/дата/Schema статьи сохранены.
  Пагинация получает суффикс страницы в опубликованных Title/Description,
  дополнительный SEO-текст на страницах пагинации не повторяется.

Canonical отображается только для чтения и всегда строится из APP_URL и прежнего
пути. Поля path/canonical/redirect/robots отвергаются серверным валидатором.
Ни старые URL, ни карта точных 301, ни исключение /blog/категория/статья/ не изменены.
Произвольные canonical и новые редиректы требуют отдельной согласованной карты;
в этом этапе они намеренно не редактируются. Staging noindex сохраняется.

## Хранение и установка

SeoRegistry описывает только существующие маршруты. SeoStore читает публикации,
SeoMetadata дополняет данные шаблона, SeoEditor хранит черновики/публикации/аудит.
Ключ — SHA256 точного пути, без домена, поэтому смена APP_URL не теряет запись.
Публичный рендер не строит весь реестр: выполняется один подготовленный SELECT
по ключу страницы. Полный реестр нужен только SEO-панели/валидации публикации.

Новые таблицы denors_seo_records и denors_seo_revisions устанавливаются через
CREATE IF NOT EXISTS без публикации примеров и изменения импортных таблиц.
Ручные SEO-данные отделены от CSV, контента, цен, заказов и смет.
SEO_ENABLED=0 и ADMIN_SEO_ENABLED=0 по умолчанию. Публичное применение независимо
от видимости редактора. SEO_ENABLED требует схему; редактор также требует
включённые админку и каталог. Read-only SEO-аудит использует публикации при флаге 1.

## Проверки

- 26 pure permissions/validation/URL/default checks — PASS.
- 159 local DB/draft/preview/publication/reset/CSRF/roles/version/duplicate checks —
  PASS. Проверены все пять типов шаблонов, canonical/H1/OG, смена origin,
  пагинация и согласованные 301. Каталог/контент/заказы/сметы/исходные файлы
  неизменны. Фикстуры восстановлены, аудит безопасности сохранён.
- 3 read-only schema/path/publication checks на пустом модуле, 515 путей — PASS.
- 37 Chromium browser checks — PASS: вход, черновик, приватный preview,
  публикация на прежнем URL, права editor/manager, Tab, отсутствие runtime JS
  ошибок и горизонтального переполнения при 320/360/375/390/400/430/768/1024/1440.
  Скриншоты 390/1440 просмотрены. Chrome запущен с разрешением вне sandbox.
  Первичная ошибка экранирования тестовой строки исправлена; повторный прогон PASS.
  Профили/скриншоты/тестовые аккаунты только в игнорируемом storage/import;
  аккаунты и SEO-публикации после теста удалены/восстановлены.
- 45 auth DB, 53 catalog admin DB, 56 content DB, 59 requests DB, 33 cart DB,
  48 estimate DB, 7340 product DB (452 товара), 1067 category DB — PASS.
- 16 live local HTTP admin/session/cookie и 19 HTTP cart/estimate — PASS.
- 15 application, 748 routing (733 legacy paths), 143 information, 410 blog,
  22 catalog, 22 product, 38 search, 340 categories, 12 SiteUrl, 42 cart,
  32 day15, 16 content-blocks, 31 request validation — PASS.
- SEO-аудит локальной БД: 515 страниц, 30 согласованных 301, 3446 проверок,
  technical_errors=[]. Известные 2 live missing/4 content pending сохраняются,
  release_ready=false. APP_URL=https://denors.ru — логический origin рендера;
  обращений к production не было.
- PHP lint 163 файлов, Node/Bash syntax, git diff --check — PASS.

Lighthouse CLI не установлен: Lighthouse не выполнен. Реальные устройства,
диктор/полная WCAG-приёмка и полевые CWV остаются. Staging ещё не обновлялся.

## Timeweb и ручная приёмка

В **локальном Git Bash**, по одной строке:

```bash
cd '/d/OneDrive/Documents/ChatGPT/Денорс'
git push -u origin feature/day20-admin-seo
bash scripts/admin/seo-staging.sh
```

Используется прежняя цепочка deploy/админка/каталог/контент/заявки, затем
новая SEO-схема, read-only проверка и только после них включение SEO-флагов.
Никакие SEO-материалы автоматически не публикуются, аккаунт сохраняется.
В этой задаче Git push/deploy не выполнялись, production не затрагивался.

1. Войти прежним аккаунтом → «SEO». Проверить фильтр и замечания.
2. Открыть существующую страницу. Сверить путь/canonical с прежним адресом.
3. Сохранить подтверждённые уникальные метаданные как черновик. Сайт ещё не меняется.
4. Проверить предпросмотр, затем отдельно опубликовать администратором.
5. В Chrome DevTools → Elements проверить один title, один canonical, Description,
   OG/Twitter и один H1; URL прежний, staging noindex сохранён.
6. Проверить категорию на page=2: прежний canonical с номером страницы,
   суффикс в метаданных, отсутствие дополнительного SEO-текста.
7. Две вкладки: устаревшая форма после чужого сохранения должна получить 409.
8. «Вернуть исходные метаданные» возвращает источник, не удаляет страницу/черновик.
   Под editor доступен только черновик, под manager раздел запрещён.

Откат кода не откатывает БД. ADMIN_SEO_ENABLED=0 выключает редактор, сохраняя
публичные SEO-публикации; SEO_ENABLED=0 возвращает исходные метаданные. Таблицы
и историю сохранять, DROP ради отката не требуется. День 20 IN PROGRESS до приёмки.

## Изменённые файлы

- app/Seo/{SeoStore,SeoRegistry,SeoMetadata}.php, app/Admin/{AdminAuth,SeoEditor}.php,
  app/Controllers/AdminSeoController.php, app/Application.php, bootstrap/app.php.
- database/schema/admin-seo.sql, .env.example.
- resources/views/pages/{admin-seo,home,information,product,search,blog}.php,
  resources/views/components/{admin-nav,seo-content}.php.
- scripts/admin/{seo-setup.php,seo-staging.sh}, scripts/import/configure-staging.php,
  scripts/deploy/activate-staging.sh, scripts/audit/seo.php.
- tests/admin-seo.php, tests/admin-seo-database.php, tests/admin-seo-readonly.php,
  tests/admin-seo-fixture.php, tests/admin-seo-browser.mjs.
- README.md, docs/{roadmap,project-spec,architecture,requirements-update-2026,
  day19-admin-requests,day20-admin-seo}.md.
