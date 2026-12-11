# День 13 — шаблоны информационных страниц

## Согласованный объём

04.12.2026 после подготовки шаблона владелец явно разрешил пять пустых страниц
с заголовками и точными исходными путями. Более раннее ограничение «только шаблоны»
заменено этим решением для этих пяти адресов:

| Путь | H1 |
| --- | --- |
| /about_us/ | О компании |
| /reviews/ | Отзывы |
| /akczii-i-skidki/ | Акции и скидки |
| /blog/ | Блог |
| /contacts/ | Контакты |

Все дают GET/HEAD 200 без Location, POST 405. URL без слеша/в другом регистре
не создают дублей и остаются 404. Контент пока только H1, без вымышленных текстов.
В подвал добавлены обычные относительные ссылки. Шапка/корзина/БД не перестраивались.

Редактирование — config/information-pages.php: Title, H1, Description, lead,
sections (heading/paragraphs/bullets). Пустое содержимое разрешено только явно
помеченным contentPending страницам. После наполнения/проверки снять contentPending.
APP_URL определяет домен canonical/og:url, путь сохраняется буквально. Смена домена
не включает production автоматически: ограничения окружения и приёмка остаются.

Из списка docs/audit/seo-live-pages-not-imported.csv удалены только эти пять строк,
осталось 31. Они перенесены в information-pages-content-pending.csv как созданные
заготовки с незавершённым содержимым. Исторический legacy-urls.csv не изменён.
SEO-аудит учитывает пять маршрутов и content_pending_paths, поэтому пустые страницы
не дают ложный release_ready. Старый production не менялся.

InformationPage — данные для отображения: точный originalPath, Title, H1,
необязательные Description/вводный текст и разделы с H2, абзацами и списками.
Она не является репозиторием, импортом, CMS или механизмом публикации.
Контент экранируется как текст; произвольный HTML не исполняется.
Реальный контент, metadata, изображения и HTML исходника разберём отдельно
при восстановлении страниц, без выдуманных условий, отзывов или юридических текстов.

Общий шаблон переиспользует существующие header/footer, CSS-токены и breakpoint
64rem. На широком экране оглавление сбоку, на узком — перед текстом.
Оно не показывается для одного раздела; ссылки ведут к фокусируемым разделам.
JS и зависимости не добавлены. Canonical и og:url строятся через SiteUrl;
title/description/OG/Twitter экранируются, отсутствующее описание не выдумывается.
Noindex сохранён. Это подготовка шаблона, не включение production-индексации.

## Локальная проверка

В корне проекта в Git Bash:

```bash
php tests/information.php
php -S 127.0.0.1:8113 -t public tests/information-preview-router.php
```

Открыть http://127.0.0.1:8113/__information-preview/.
Это изолированный пример из tests/fixtures/information-page.php, не текст компании.
Preview-router работает только в PHP dev-server с локальным клиентом. Через обычный
Application и на Timeweb этого маршрута нет; tests/ находится вне public/.
БД, импорт и секреты для preview не нужны. Сервер остановить Ctrl+C.

Chrome DevTools → Device Toolbar: 320/375/768/1024 px. Проверить переносы,
оглавление, навигацию Tab/Enter, переход/фокус в раздел, Console и отсутствие
горизонтальной прокрутки. Elements: один H1, разделы H2, один canonical.
Network: HTML и CSS 200; noindex/no-store, POST preview возвращает 405.
Не использовать проверочный контент как готовые страницы магазина.

## Проверки и результат

- 169 проверок данных, экранирования, структуры, canonical/SEO, якорей и сохранения
  31 отложенного маршрута и пяти созданных страниц — PASS.
- Прежние application/routing/catalog/product/search/import/categories/site-url/cart
  — PASS. Новых операций с БД нет, проверочные заказы не создавались.
- Браузер 320/375/768/1024: оглавление и фокус работают, горизонтального
  переполнения и ошибок Console не обнаружено. Для длинного пункта исправлено
  выравнивание номера оглавления по первой строке.
- PHP lint: 81 файл; Bash syntax, git diff --check и 6 HTTP/HEAD/method/CSS
  проверок локального preview — PASS.
- Lighthouse и реальные устройства не проверены; установленного Lighthouse CLI нет.

Статус Дня 13 — IN PROGRESS: шаблон и пять заготовок готовы, наполнение отложено.
День 14 не начинался. Финальная SEO-приёмка сайта по-прежнему отдельный этап.

## Timeweb

После локального коммита, из локального Git Bash:

```bash
git push -u origin feature/information-templates
bash scripts/deploy/staging.sh
```

Только код, без переимпорта и миграций. Стандартный deploy выполняет новый
tests/information.php вместе с прежними проверками и HTTPS/noindex smoke.
При необходимости повторить тест по SSH из активного release:

```bash
ssh -4 -i ~/.ssh/denors_timeweb ci11012@vh310.timeweb.ru 'root=/home/c/ci11012/denors.site-laboratory.ru; public=$(readlink -f "$root/public_html"); cd "${public%/public}" && /opt/php83/bin/php tests/information.php'
```

Ожидаемо: PASS 169 checks. После обновления открыть пять путей из таблицы:
должны отображаться соответствующие заголовки, общий header/footer, без основного текста.
Проверить, что прежние каталог, корзина и оформление продолжают работать.
Настоящий визуальный preview предусмотрен только локально. Автоматический Linux
self-test выполняется при staging deploy, в этой задаче удалённо не запускался.

## Изменённые файлы текущего дополнения

- config/information-pages.php — пять страниц и место дальнейшего редактирования.
- app/Application.php — пять точных GET/HEAD маршрутов и ссылки подвала.
- resources/views/components/site-footer.php — ссылки на пять страниц.
- scripts/audit/seo.php — проверка новых маршрутов и незавершённого контента.
- tests/http-staging.sh — реальные GET/HEAD/POST для пяти страниц.
- docs/audit/seo-live-pages-not-imported.csv — 31 оставшийся URL.
- docs/audit/information-pages-content-pending.csv — пять заготовок для наполнения.

Файлы шаблона/документации (дополненные либо созданные ранее):

- app/Content/InformationPage.php — данные и проверка структуры.
- resources/views/pages/information.php — общий серверный шаблон.
- public/assets/css/information.css — изолированные адаптивные стили.
- tests/information.php — проверки безопасности, SEO, якорей и старых URL.
- tests/fixtures/information-page.php — тестовый контент без данных компании.
- tests/information-preview-router.php — закрытый для обычного web локальный preview.
- scripts/deploy/activate-staging.sh — запуск нового теста.
- README.md, docs/project-spec.md, docs/roadmap.md, docs/cart-orders.md,
  docs/information-pages.md — статус, границы и уточнение схемы заказов.


## Проверка пяти страниц 04.12.2026

169 information checks и 27 HTTP routing checks — PASS; 7340 товарных и 1067
категорийных DB checks — PASS. SEO-аудит: 513 прямых страниц, 3397 проверок,
technical_errors=[], 31 отсутствующий старый HEAD-200 URL, пять content_pending_paths,
release_ready=false. Это локальная сверка, не новый обход старого сайта/Timeweb.
В браузере открыты все пять страниц по ссылкам подвала; 320 px без переполнения,
Console без ошибок. Условные домены проверены отдельно: canonical и og:url меняются
через APP_URL без утечки технического имени на рабочем origin.
На Timeweb текущая версия ещё не установлена. Production и содержимое БД не менялись.

Итог дополнения: PHP lint 82 файлов, Bash syntax и git diff --check — PASS.


## Дополнение 11.12.2026

/blog/ теперь обслуживается BlogController с реальной статьёй/категорией, поэтому
исключён из config/information-pages.php и списка content pending. Остальные
четыре заготовки не менялись. Tests/information.php адаптирован к этому состоянию:
140 checks PASS. В актуальном списке отсутствующих 2 URL (политика/доставка),
29 решений по прежним адресам вынесены в отдельную карту. [День 14](blog.md).
