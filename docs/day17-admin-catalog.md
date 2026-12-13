# День 17 — каталог в админке

Последующее сообщение владельца: «В панель вошел переходим к следующему дню».
Переход к [Дню 18](day18-admin-content.md) разрешён. Доступ подтверждён, но полная
ручная проверка CRUD отдельно не сообщалась; День 17 REVIEW, а не автоматический DONE.

13.12.2026. По разрешению владельца принят День 16 и начат День 17. Git до
изменений чистый, 40736dd, feature/day16-admin-auth. Ветка: feature/day17-admin-catalog.
День 17 IN PROGRESS до приёмки Timeweb. День 18 не начат, production не затронут.

## Объём

- /admin/products/: поиск по названию/SKU/source ID/производителю, страницы по 30
  товаров, форма существующего товара. Название, SKU, H1, текстовое описание,
  цена/NULL, наличие, категории/подкатегории, производитель и характеристики.
- /admin/categories/: все реальные категории, родитель и прежний URL; редактирование
  названия/текста/родителя. Self/descendant cycles и неизвестный родитель отклоняются.
- /admin/manufacturers/: пустой начальный справочник, добавление подтверждённого
  названия/переименование. Дубли без учёта регистра запрещены. Производитель
  назначается товару, отображается в карточке и участвует в текстовом поиске.
- Характеристики: до 30 строк «Название = значение», без пустых/дублированных
  названий. Выводятся существующим компонентом характеристик, с экранированием.
- administrator/editor: просмотр и запись каталога. manager: только просмотр.
  Проверка серверная на каждом GET/POST, также CSRF; гостю — переход на вход.
- Версия формы защищает от потерянных обновлений: устаревший POST получает 409
  с предложением открыть актуальные данные. Валидация 422 сохраняет ввод;
  ошибки полей связаны через aria-invalid/describedby, HTML не исполняется.
- Успех — обычный POST/303/GET. Новых UI-библиотек/клиентских обработчиков нет.

Существующие source ID, ключи категорий, URL, canonical, изображения, импортные
SEO поля не редактируются. Создание/удаление старых товарных/категорийных страниц
не добавлялось: новые позиции требуют подтверждённых source ID и карты URL.
SEO-панель, загрузки медиа, редакторы страниц/заказов остаются в своих этапах.
Справочник не наполнен догадками: структурированных брендов/характеристик в
текущем импорте нет; сотрудники могут вносить только подтверждённые данные.

## Архитектура и импорт

Аудит обнаружил, что CSV upsert перезаписывает поля denors_products/categories.
Поэтому исходный импорт не переписывается формами. CatalogChanges — слой ручных
полей поверх тех же source ID, не второй каталог/набор URL:

- denors_catalog_changes: тип/ключ существующей записи, allowlist полей, JSON,
  версия, actor, дата. Только отличия от исходного импорта; неизменённые поля
  продолжают обновляться из CSV. Возврат к исходному значению снимает приоритет
  поля. CRLF/LF нормализуются, исходные значения доступны в раскрываемом блоке
  формы. Неизвестные/immutable поля не применяются.
- denors_catalog_revisions: предыдущая/следующая ручная версия, actor, UTC.
- denors_manufacturers: название, нормализованный hash для уникальности, версия.

ProductRepository применяет слой для карточек, поиска, категорий/родителей и
привязок. Фильтрация категории сохраняет отбор нужных product ID до чтения
описаний; весь каталог не загружается ради одной категории. Производители и
ручные записи читаются пакетно в списках, без запроса бренда для каждой карточки.
ProductSelection применяет те же ручные цены/наличие для корзины и сметы, включая
FOR UPDATE при оформлении. Транзакционное сохранение CatalogEditor пишет версию,
полный revision и security event атомарно. Общий advisory lock с импортом
исключает параллельный импорт/редактирование и проверяет циклы последовательно.

Исходные payload/hash/пути/таблицы и CSV-скрипты не менялись. Повторный импорт
обновляет исходные значения, ручные остаются приоритетными. Флаг
ADMIN_CATALOG_ENABLED=0 скрывает редактор, но не отменяет сохранённые публичные
правки. Код до Дня 17 не читает этот слой: при rollback на старый код временно
отображаются импортные значения, сами ручные записи не удаляются.
Бэкапы каталога должны включать три новые таблицы вместе с исходным каталогом.

## Проверки

- 53 локальных DB/route/permission/import/commerce checks — PASS: права трёх ролей,
  CSRF, цена/NULL/наличие, XSS/ошибки/сохранение ввода, назначения категорий,
  manufacturer create/rename/duplicate/conflict, характеристики, циклы/смена родителя,
  неизменность source ID/URL, conflict 409, ревизии и совпадение server snapshot.
- Оба настоящих импортера load.php/load-categories.php выполнены dry-run с ручными
  правками: applied=false, данные/связи/правки сохранены. Также имитирован upsert
  исходного имени/цены в локальной транзакции: ручные значения не потерялись.
- 14 настоящих Chrome checks — PASS: editor login, списки, создание производителя,
  native POST формы товара, цена/атрибуты после PRG, прежний публичный URL,
  отсутствие горизонтального переполнения на 320/360/390/768/1024/1440 и console errors.
  Скриншоты 390/1440 просмотрены. Fixture cleanup восстановил ручные записи и удалил
  собственные тестовые brands/accounts/revisions; security audit оставлен.
- 40 read-only checks — PASS: схема, ссылки, иерархия, неизменные пути,
  совпадение цены/названия в карточке и commerce snapshot. Этот тест разрешён staging.
- 45 auth DB, 16 auth HTTP, 33 cart DB, 48 estimate DB, 19 HTTP форм — PASS.
- 7340 product DB (452 товара), 1067 category DB (54 категории) — PASS.
  Старая импортная база/медиа/заказы/сметы в тесте редактора не менялись.

Мутирующие catalog DB/browser tests строго требуют APP_ENV=local и denors_local.
Они не запускаются на Timeweb. Read-only staging проверка ничего в товарах не пишет.
Fixture credentials создаются случайно, приватны, не выводятся в консоль/Git и
удаляются в finally. Проверять настоящий телефон/диктор/Lighthouse ещё предстоит.
Production, реальные письма и следующие редакторы не затронуты.

PHP lint 126 файлов, Node/Bash syntax, 15 application, 748 routing, 22 catalog,
22 product, 38 search, 340 categories, 12 SiteUrl, 42 cart, 143 information,
410 blog, 32 day15 и 15 modal logic — PASS.

## Запуск локально

После приватной настройки local DB и установки admin schema:

```bash
php scripts/admin/catalog-setup.php
php tests/admin-catalog-database.php
php tests/admin-catalog-readonly.php
```

Включить ADMIN_ENABLED=1, CATALOG_ENABLED=1, ADMIN_CATALOG_ENABLED=1.
Для локального сервера с этими флагами:

```bash
node tests/admin-catalog-browser.mjs http://127.0.0.1:8118
```

Нужны PHP CLI/Node/установленный Chrome; CHROME_BINARY переопределяет путь.
JSON fixtures и профили/скриншоты — только в игнорируемом storage/import.
Прежние DB-тесты корзины/сметы теперь выбирают реальные effective fixtures, чтобы
ручная цена/наличие не делали исходный SQL fixture неверным.

## Обновление Timeweb

В локальном Git Bash, по одной строке:

```bash
cd '/d/OneDrive/Documents/ChatGPT/Денорс'
git push -u origin feature/day17-admin-catalog
bash scripts/admin/catalog-staging.sh
```

Используется прежний deploy, затем setup трёх таблиц, read-only проверка и включение
ADMIN_CATALOG_ENABLED последним шагом. ADMIN_ENABLED сохраняется. Внешние GET
каталога без cookie должны вернуть 303 на вход. Аккаунт Дня 16 сохраняется.
В этой задаче Git push/Timeweb deploy не выполнялись.

Войдите под существующим аккаунтом: меню «Товары / Категории / Производители».
Найдите товар, откройте форму и сравните source ID/URL с сайтом. Для проверки
возьмите подтверждённые данные, заранее запишите исходное значение, измените одно
поле и восстановите его после проверки; публичная карточка/корзина/смета должны
показывать одинаковую цену. 0/пусто — без цены. Убедитесь, что после выхода запись
недоступна; manager POST получает 403. В двух вкладках откройте одну запись,
сохраните первую, затем вторую: должен быть 409, первая правка сохраняется.
Категорию нельзя сделать собственным потомком. При переименовании/смене родителя
её исходный URL остаётся. Не задавайте тестовые вымышленные brands на размещённом сайте.

## Файлы

- app/Admin/CatalogEditor.php, app/Catalog/CatalogChanges.php — запись/чтение слоя.
- app/Controllers/AdminCatalogController.php, admin-nav.php, admin-catalog.php,
  pages/admin.php, public/assets/css/admin.css — защищённые списки и формы.
- app/Admin/AdminAuth.php, app/Controllers/AdminController.php, app/Application.php,
  bootstrap/app.php, .env.example — роли/общие headers/подключение и флаг.
- app/Import/ProductRepository.php, app/Commerce/ProductSelection.php,
  app/Catalog/ProductDetails.php, ProductSearch.php, pages/product.php — единые поля сайта.
- database/schema/admin-catalog.sql, scripts/admin/catalog-setup.php,
  catalog-staging.sh, scripts/import/configure-staging.php — установка только staging.
- tests/admin-catalog-{database,readonly,fixture}.php, admin-catalog-browser.mjs,
  fixtures/commerce-products.php, cart-database.php, estimate-database.php — проверки.
- README.md, docs/architecture.md, project-spec.md, requirements-update-2026.md,
  roadmap.md, day16-admin-auth.md и этот отчёт — текущее состояние/приёмка.
