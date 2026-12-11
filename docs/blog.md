# День 14 — блог и точные редиректы

## Источники и решения владельца

11.12.2026 предоставлена таблица seo-live-pages-not-imported.xlsx: семь строк,
из них одна статья, категория, /blog/ и четыре старые статьи. Столбец E содержит
решения, а не новый контент. Файл прочитан без изменений; SHA256:
fa82d43860ea07d4e3bc084cd0626b31b442b2ae07325a4611bd07893a03753c.
Необходимый контент получен read-only с существующего denors.ru, а не выдуман.

Владелец явно разрешил изменение структуры URL и точные 301. Уточнение в чате:
политику оставить; test/test-2 направить на главную. Доставка без отдельного
решения не перенаправлялась. Правило сохранения старых URL имеет адресное
исключение для карты config/blog-redirects.php; общего catch-all нет.

## Новые страницы

- /blog/ — выдача опубликованных статей и категории.
- /blog/antiterroristicheskaya-bezopasnost/ — категория.
- /blog/antiterroristicheskaya-bezopasnost/antiterroristicheskaya-bezopasnost-v-uchebnyh-zavedeniyah-kompleksnye-resheniya-2026-goda-ot-denors/ — статья.

Источник статьи:
https://denors.ru/antiterroristicheskaya-bezopasnost-v-uchebnyh-zavedeniyah-kompleksnye-resheniya-2026-goda-ot-denors/.
Перенесены Title, H1, Description, дата публикации 06.04.2026, 27 блоков основного
текста и списков с исходной нумерацией. Убраны оболочка WordPress, формы входа,
сторонние скрипты и рекомендации других статей. Текст экранируется сервером,
произвольный HTML не исполняется. Правовые/коммерческие утверждения исходника
не пересочинялись; это перенос авторского материала, не новый юридический аудит.

Исходная картинка 1024×1024 скачана с /wp-content/uploads/2026/04/
antiterroristicheskaya-bezopasnost-v-uchebnyh-zavedeniyah.png и хранится в Git как
public/assets/images/blog/antiterroristicheskaya-bezopasnost.png (632299 байт).
Снимок контента и provenance — resources/content/blog.json. Оригинальный HTML
и промежуточные файлы — приватная ignored storage/audit/blog/, не часть релиза.
Старый WordPress не изменялся.

## Маршруты и SEO

| Решение | Количество |
| --- | ---: |
| Старая статья → новый адрес статьи | 1 |
| Старая категория → новый адрес категории | 1 |
| Четыре другие статьи → /blog/ | 4 |
| Пять остальных категорий блога → /blog/ | 5 |
| Метки product-tag → / | 16 |
| /test/ и /test-2/ → / | 2 |
| Новых 301 всего | 29 |

Таблица с каждой парой: [audit/blog-url-decisions.csv](audit/blog-url-decisions.csv).
Исходная строка с 404 в XLSX также направлена в блог по более позднему общему
указанию владельца «отсутствующие адреса направить на блог».
Существующий товарный 301 не изменён и хранится в config/legacy-redirects.php.

Редиректы относительные, в один переход, сохраняют query; GET/HEAD 301,
POST 405. Другие неизвестные пути и не перечисленные метки — 404.
Из прежних 31 отложенного адреса 29 вынесены в карту решений, осталось два:
/privacy-policy/ и /delivery/. Они не подменены произвольным текстом.
Блог исключён из списка информационных заготовок; остальные четыре всё ещё
нуждаются в наполнении. Исторический legacy-urls.csv не переписывался.

Canonical/OG/BlogPosting используют APP_URL; внутренние ссылки и Location
относительные. Title/Description/H1 берутся из источника, отсутствующее описание
категории не выдумывается. Staging noindex/no-store и production guard сохранены.
Пагинация — 12 статей на страницу; ?page=1 не генерируется, номера вне диапазона
дают 404, canonical страницы 2 содержит ?page=2. С одной статьёй пагинация скрыта.

301 на общую, неэквивалентную страницу выполнены по решению владельца: это не
гарантия переноса поисковых сигналов и может оцениваться поисковиком как soft 404.
Полноту рабочего переноса не подтверждаем: политика/доставка и четыре заготовки
ещё не готовы. SEO-audit продолжает возвращать release_ready=false.

## Проверки

- 383 blog/content/redirect/SEO/pagination checks: обе базы APP_URL, все новые пути,
  29 точных редиректов, GET/HEAD/POST, отсутствие цепочек, неизвестные URL,
  source blocks/SEO/date/image, JSON-LD, экранирование и изолированная пагинация — PASS.
- 140 information; прежние 15 application, 748 routing, 22 catalog, 22 product,
  38 search, 2284 import, 340 categories, 12 site URL, 42 cart — PASS.
- 7340 product DB, 1067 category DB, 33 cart DB/route — PASS. Проверочные заявки
  удалены; содержимое каталога сохранено. Миграций и импортов БД нет.
- 35 настоящих HTTP blog/redirect/preserved-404 checks и 27 HTTP routing checks — PASS.
- SEO-аудит: 515 прямых страниц, 30 точных 301 (с прежним товарным), 3440 checks,
  technical_errors=[], 2 live missing, 4 content pending, release_ready=false.
- Браузер: блог → категория → статья, картинка загружается; 320/375/768/1024 px
  без горизонтального переполнения, Console без ошибок. Браузерная проверка была
  восстановлена после истечения сессии инструмента и завершена.
- Lighthouse и реальные устройства не проверены; установленного Lighthouse CLI нет.
- PHP lint 87 файлов, Bash syntax, CSS-токены и git diff --check — PASS.

Тесты можно повторить: php tests/blog.php, php tests/information.php,
php scripts/audit/seo.php (последний требует настроенную разрешённую БД).
Это локальные результаты. Текущая версия на Timeweb в задаче не устанавливалась.
День 14 — REVIEW, День 15 не начат.

## Обновление и приёмка Timeweb

Из локального Git Bash в корне проекта после локального коммита:

```bash
git push -u origin feature/blog
bash scripts/deploy/staging.sh
bash tests/http-staging.sh
bash tests/http-blog-staging.sh
```

Только code deploy: JSON/изображение входят в архив Git. Переимпортировать каталог
или создавать таблицы не нужно. Стандартный activation запускает tests/blog.php
и прежние тесты, HTTPS/noindex smoke и Linux self-test остаются включены.
На хостинге PHP 8.3, APP_URL технического домена, прежние флаги корзины сохраняются.

Проверить /blog/, категорию и статью; старые URL из CSV должны делать ровно один
301. В Chrome DevTools → Network: Preserve log, переход по старому адресу;
последовательность 301 → 200, без технических/лишних промежуточных адресов.
Проверить H1, title/description, canonical; после смены APP_URL в разрешённом
будущем окружении canonical/OG/Schema должны использовать новый origin.
Device Toolbar: 320/375/768/1024, категория/карточка/изображение/длинный заголовок;
Console без ошибок. Политика и доставка пока 404 без Location — осознанно оставлены.
Наличие 301 не означает разрешение production deploy или снятие noindex.

## Изменённые файлы

- app/Content/BlogCatalog.php, app/Controllers/BlogController.php — проверенный контент и SSR.
- resources/content/blog.json — реальная статья/категория и provenance.
- resources/views/pages/blog.php, public/assets/css/blog.css — интерфейс.
- public/assets/images/blog/antiterroristicheskaya-bezopasnost.png — исходная картинка.
- app/Application.php, config/blog-redirects.php — прямые маршруты и 29 редиректов.
- config/information-pages.php, resources/views/components/site-footer.php — подключение блога.
- scripts/audit/seo.php, scripts/deploy/activate-staging.sh — аудит и тест перед активацией.
- tests/blog.php, tests/http-blog-staging.sh, tests/information.php — проверки.
- docs/audit/blog-url-decisions.csv, seo-live-pages-not-imported.csv,
  information-pages-content-pending.csv — решения и актуальные остатки.
- README.md, docs/project-spec.md, docs/roadmap.md, docs/information-pages.md,
  docs/seo-url-audit.md, docs/blog.md — требования, статус и инструкция.


## Дополнение MASTER и текущий День 14 — 11.12.2026

Владелец повторно сохранил новую структуру блога как исключение из общего
требования неизменности URL. Маршруты и 29 редиректов не менялись. В рамках
текущего дня добавлен BreadcrumbList на выдачу/категорию/статью (2/3/4 элемента)
рядом с BlogPosting, с origin из APP_URL. Новые тесты подтверждают иерархию,
позиции и отсутствие технического домена. 403 blog checks и 140 information — PASS.
UI/контент/JS/CSS не изменялись. [Общая матрица корректировок](requirements-update-2026.md).


## Повторная приёмка Дня 14 — 11.12.2026

Read-only проверка технического Timeweb подтвердила 35 HTTP проверок и
canonical/OG/BreadcrumbList всех трёх страниц, BlogPosting/Title/H1/Description/
исходную дату статьи. Точный Git-коммит удалённой системы не определялся.

В tests/http-blog-staging.sh устранены две особенности Git Bash: открытая карта
больше не мешает очистке каталога после отказа сети, URL-аргументы валидатора
не преобразуются в файловые пути Windows. Исходный exit code curl сохраняется,
ошибки статуса/Location выводят адрес/ожидание/результат. CLI-only
tests/check-blog-response.php проверяет живой HTML, а tests/blog.php — его
положительные и отрицательные сценарии. Локально 410 blog checks PASS.

Приоритеты трёх коммерческих сценариев уточнены в requirements-update-2026.md.
Сам блог и карта URL не менялись, смета/Glass/админка здесь не реализовывались.
Для доставки доработанных тестов применяются команды текущей ветки из
requirements-update-2026.md. Deploy в этой задаче не выполнялся.
