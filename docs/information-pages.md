# День 13 — шаблоны информационных страниц

## Согласованный объём

04.12.2026 владелец разрешил День 13 и уточнил: подготовить шаблоны, реальные
страницы пока отложить. Это не восстановление девяти старых страниц и не решение
по 36 отложенным URL. В Application не добавлено ни одного маршрута или ссылки.
Старый WordPress, production, БД, формы заказов и структура URL не менялись.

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

- 83 проверки данных, экранирования, структуры, canonical/SEO, якорей и сохранения
  всех 36 отложенных маршрутов без публикации/редиректов — PASS.
- Прежние application/routing/catalog/product/search/import/categories/site-url/cart
  — PASS. Новых операций с БД нет, проверочные заказы не создавались.
- Браузер 320/375/768/1024: оглавление и фокус работают, горизонтального
  переполнения и ошибок Console не обнаружено. Для длинного пункта исправлено
  выравнивание номера оглавления по первой строке.
- PHP lint: 81 файл; Bash syntax, git diff --check и 6 HTTP/HEAD/method/CSS
  проверок локального preview — PASS.
- Lighthouse и реальные устройства не проверены; установленного Lighthouse CLI нет.

Статус Дня 13 — IN PROGRESS: шаблоны готовы, реальные страницы отложены.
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

Ожидаемо: PASS 83 checks. Новые информационные страницы на сайте не появятся.
Проверить, что прежние каталог, корзина и оформление продолжают работать.
Настоящий визуальный preview предусмотрен только локально. Автоматический Linux
self-test выполняется при staging deploy, в этой задаче удалённо не запускался.

## Изменённые файлы

- app/Content/InformationPage.php — данные и проверка структуры.
- resources/views/pages/information.php — общий серверный шаблон.
- public/assets/css/information.css — изолированные адаптивные стили.
- tests/information.php — проверки безопасности, SEO, якорей и старых URL.
- tests/fixtures/information-page.php — тестовый контент без данных компании.
- tests/information-preview-router.php — закрытый для обычного web локальный preview.
- scripts/deploy/activate-staging.sh — запуск нового теста.
- README.md, docs/project-spec.md, docs/roadmap.md, docs/cart-orders.md,
  docs/information-pages.md — статус, границы и уточнение схемы заказов.
