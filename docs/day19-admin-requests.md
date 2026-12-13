# День 19 — обработка заявок и настройки связи

13.12.2026. По прямому разрешению владельца начат следующий день исходного плана.
Исходный Git чистый, feature/day18-admin-content, HEAD ddcde24. Рабочая ветка:
feature/day19-admin-requests. Проверены ТЗ, roadmap, MASTER/Cursor rules и связи
админки с корзиной, сметой, контактами. Полная staging-приёмка Дня 18 не подтверждена,
его статус не закрывается автоматически. День 20 не начат, production не затронут.

## Реализация

- Сводка в /admin/: количество заказов, смет, обращений, отдельно новые.
- /admin/requests/: три типа, фильтр статуса, страницы по 25 записей, карточка.
  Телефон/почта доступны только в закрытой карточке. Состав из сохранённого снимка:
  артикул, количество, цены оборудования, услуги, параметры объекта. NULL остаётся
  неизвестной ценой; текущий каталог не подменяет цену уже отправленной заявки.
- Статусы: новое, в работе, ожидает ответа, завершено, отменено. Это обработка,
  не платёжные/складские операции. Внутренние заметки до 4000 символов, история:
  UTC, сотрудник, прежний/новый статус. Интерфейса удаления истории нет.
- Ручная регистрация реально полученного обращения: имя, содержание, канал,
  источник/основание обработки обязательны; телефон/почта — если даны.
  Повторная отправка с тем же ключом не создаёт вторую запись.
  Публичная форма обращения и интеграция входящих мессенджеров не добавлялись.
- /admin/contact-settings/: два телефона, почта, Telegram/MAX/VK, видимость
  существующей Glass-панели. Пустые каналы скрываются, минимум один остаётся.
  До первой записи действуют прежние контакты и ENV; сохранённые значения
  приоритетны над ENV, не меняют .env/код. Контакты общие для footer/sheet.
  Мессенджеры только HTTPS, произвольные HTML/JS URL запрещены.
  Есть закрытая история настроек до/после и автор.

Administrator/manager читают и обрабатывают заявки. Editor получает 403 без PII,
включая прямой GET/POST. Контакты меняет только administrator. Гость — 303 на вход,
выключенный модуль — 404. Права повторно проверяются в транзакции по active/role.
POST требуют CSRF. Устаревшая версия — 409; введённый комментарий остаётся в форме.
Статус, заметка и аудит атомарны. Prepared statements, экранирование,
no-store/noindex и CSP админки без скриптов сохранены.

Новые таблицы: denors_inquiries, denors_request_workflow, denors_request_events,
denors_contact_settings, denors_contact_revisions. Установка CREATE IF NOT EXISTS,
без тестовых записей и без переписывания старых таблиц. Статусы test_new,
токены/состав/цены/контакты исходных заявок неизменны. Обработка хранится отдельно
по (request_kind, request_id), начальное состояние new. Смена статуса не превращает
тестовую заявку в реальную. Receipt не получает внутреннюю историю/комментарии;
токены не передаются в HTML админки. В журнал безопасности пишется событие без PII.

ADMIN_REQUESTS_ENABLED=0 по умолчанию. При 1 и включённой админке подключаются
обработка и публичные контакты. Схема устанавливается до включения.
URL, canonical, карта 301 и robots неизменны. SEO-аудит учитывает контакты из БД.
Реальная почта выключена: публичный email — ссылка для связи, не SMTP и не
подтверждённый получатель уведомлений. Получатель/подключение согласуются отдельно.
Онлайн-оплаты нет.

## Проверки

- 31 pure permission/settings/validation, 59 local DB/role/PII/snapshot/history/
  CSRF/version/idempotency, 10 read-only schema/list/settings — PASS.
  Фикстуры удалены, настройки восстановлены, аудит сохранён; каталог/снимки неизменны.
- 38 Chromium browser — PASS: вход, обращение, статус/экранированная заметка/история,
  фильтр, права, переключение панели, Tab, отсутствие runtime JS ошибок и переполнения
  при ширинах 320/360/375/390/400/430/768/1024/1440. Скриншоты 390/1440 просмотрены.
  Headless Chrome вне sandbox с разрешением; внутри sandbox закрылся до HTTP.
  Профили/скриншоты/фикстуры только в игнорируемом storage/import.
- Регрессии: 45 auth DB, 53 catalog admin DB, 56 content DB, 33 cart DB,
  48 estimate DB, 7340 product DB (452 товара), 1067 category DB — PASS.
- 16 live local HTTP admin/session/cookie, 19 HTTP cart/estimate — PASS.
- 15 application, 748 routing (733 legacy paths), 143 information, 410 blog,
  22 catalog, 22 product, 38 search, 340 categories, 12 SiteUrl, 42 cart,
  32 day15, 16 content-blocks — PASS.
- Локальный SEO read-only: 515 страниц, 30 согласованных 301, 3446 проверок,
  technical_errors=[]; известные 2 live missing/4 content pending сохраняются,
  release_ready=false. APP_URL=https://denors.ru только логический origin рендера;
  запросов к production не было.
- PHP lint 151 файлов, Node/Bash syntax, git diff --check — PASS.

Lighthouse CLI не найден, Lighthouse не выполнен. Полный WCAG/диктор/реальные
телефоны, полевые CWV и staging-приёмка остаются.

## Timeweb и приёмка

В **локальном Git Bash**, по одной строке:

```bash
cd '/d/OneDrive/Documents/ChatGPT/Денорс'
git push -u origin feature/day19-admin-requests
bash scripts/admin/requests-staging.sh
```

Скрипт: прежняя цепочка deploy/админка/каталог/контент, новая схема, read-only
проверка, затем включение флага. Пробные обращения/контакты на хостинге не создаются.
Учётная запись сохраняется. В этой задаче Git push/deploy не выполнялись.

1. Войти прежним аккаунтом: сводка, «Заявки», «Настройки связи». Пустой список штатный.
2. Оформить тестовую корзину и независимую смету на staging. Найти в нужной вкладке,
   проверить контакты/состав/NULL/услуги/параметры.
3. Изменить статус и оставить внутренний комментарий. Проверить историю/автора;
   публичное подтверждение не должно содержать заметку.
4. Две вкладки: после сохранения первой старая вторая получает 409 без затирания.
5. Проверить фильтр и пагинацию при количестве >25.
6. Зарегистрировать только реально полученное обращение с основанием обработки;
   проверить отсутствие дубля при повторной отправке.
7. Сохранить только действующие контакты, проверить footer/sheet и переключение
   панели на 390 px. Под manager настройки запрещены, под editor заявки запрещены.
8. После выхода оба новых раздела переводят на вход.

Откат кода не откатывает БД. Для выключения вернуть ADMIN_REQUESTS_ENABLED=0
в приватном .env, сохраняя таблицы/историю; контакты вернутся к defaults/ENV.
DROP таблиц ради отката не требуется. День 19 IN PROGRESS до приёмки.

## Изменённые файлы

- app/Admin/{AdminAuth,RequestDesk,ContactSettings}.php,
  app/Controllers/{AdminController,AdminRequestsController}.php,
  app/Application.php, bootstrap/app.php, .env.example.
- database/schema/admin-requests.sql; resources/views/pages/{admin,admin-requests}.php;
  resources/views/components/{admin-nav,site-footer}.php; public/assets/css/admin.css.
- scripts/admin/{requests-setup.php,requests-staging.sh},
  scripts/import/configure-staging.php, scripts/deploy/activate-staging.sh, scripts/audit/seo.php.
- tests/admin-requests.php, tests/admin-requests-database.php,
  tests/admin-requests-readonly.php, tests/admin-requests-fixture.php,
  tests/admin-requests-browser.mjs.
- README.md, docs/{roadmap,project-spec,architecture,requirements-update-2026,
  day18-admin-content,day19-admin-requests}.md.


13.12.2026 владелец разрешил переход к [Дню 20](day20-admin-seo.md). Локальный результат сохранён коммитом 1d383a0; полная staging-приёмка Дня 19 не подтверждена и автоматически завершённой не считается.
