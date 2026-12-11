# День 15 — покупка, независимая смета и мобильная связь

Последующая UX-корректировка: [Modal/Bottom Sheet сметы](estimate-modal-ux.md).
Она заменяет прежнюю длинную форму общей компактной формой и диалогом, сохраняя
резервный URL/БД/серверную логику. Свободный ввод объекта заменён настроенным select
с сохранением старых значений. Ниже — исходный отчёт Дня 15; актуальная проверка UI
и новые файлы находятся в дополнении. День 15 остаётся IN PROGRESS.

## Объём и состояние

Владелец явно разрешил следующий день и продолжение. Работа начата с чистого
Git на feature/requirements-update-2026 (HEAD 8479984), создана отдельная
feature/day15-commerce-ux. История и остальные статусы 30-дневного плана сохранены.
Выполнены согласованные дополнительные задачи блока 11–15, без перехода к админке.

Локально реализованы три сценария в **тестовом режиме**. Заказ и смета сохраняются
в разных таблицах, но реальные письма менеджеру пока не отправляются. Оплаты,
оформления доставки, CRM и админки нет. Это не готовность production.
День 15 остаётся IN PROGRESS до визуальной/staging-приёмки, проверки клавиатуры
и устройств, а также согласованного подключения уведомлений.

## Аудит покупки и исправления

- Кнопка «Купить» добавляет товар в прежнюю корзину. «Рассчитать смету» — в отдельную
  смету. Оба действия используют выбранное количество из одной формы, без дублирования
  поля. Товар без цены доступен, нулевая цена не выдумывается; недоступный не добавляется.
- Валидация контактов выделена в Customer; ошибки одновременно собираются по полям.
  Cart::customer сохранён как совместимый публичный интерфейс. Не потеряны проверка
  UTF-8/лимитов, телефон, optional email, согласие и honeypot.
- Общая сводка ошибок со ссылками на поля, autofocus/tabindex, aria-invalid и
  aria-describedby. Значения сохраняются экранированными. Ошибка CSRF даёт страницу
  с понятным восстановлением, вместо отдельной строки без навигации.
- Количество имеет numeric inputmode, step=1 и доступные названия товара для
  обновления/удаления повторяющихся строк.
- Общие ProductSelection и шаблоны selection-lines/customer-fields используются
  корзиной и сметой. Серверное чтение/блокировка цен и проверки количества/итога
  не копируются в отдельный второй каталог. Данные прежней корзины не мигрируются.

## Независимая смета

- Технические GET/POST /estimate/, собственный GET /estimate-received/; при флаге 0
  маршруты отсутствуют. Исходные SEO-адреса и карта редиректов не менялись.
- EstimateFlow выполняет роль сервиса заявки; EstimateController координирует HTTP,
  EstimateRepository — PDO/транзакцию. Item/Request представлены проверенными
  массивами, как в существующей архитектуре корзины, без нового framework/ORM.
- Отдельные session keys estimate_*, таблица denors_estimates, собственные ID,
  UTC-дата, submission key и закрытый токен результата. CSRF общий для одной
  анонимной сессии, состав/история/квитанции корзины и сметы независимы.
- Снимок хранит товары/SKU/количество/серверные цены, выбранные услуги, тип и
  параметры объекта, контакты и комментарий, известную сумму оборудования,
  признак уточнения стоимости и test_new. Клиентские цены не принимаются.
- В config/estimate-services.php только монтаж и техническое обслуживание:
  они подтверждены владельцем в действующем лозунге. Прочие примеры MASTER не
  опубликованы как оказываемые услуги. Цены услуг NULL: «Стоимость рассчитывается
  индивидуально». Они не входят в сумму оборудования как ноль.
- Тип объекта — свободное поле, параметры — текст, без вымышленных справочников
  объектов/тарифов. Выбор услуг необязателен. Для текущей сметы нужен хотя бы один товар.
- Транзакция/FOR UPDATE, повторная проверка снимка/наличия, атомарное сохранение,
  уникальный ключ и POST/303/GET. Повтор завершённого POST не создаёт дубликат и
  не очищает новую смету. Лимит пять новых тестовых смет на сессию за десять минут.
- Квитанция доступна только своей сессии и не выводит контактные поля клиента;
  PII не попадает в URL/логи/Git. Нет публичного endpoint удаления/чтения чужих заявок.

## Glass-панель и контакты

- На действующем мобильном breakpoint 40rem: Главная / Магазин / Связаться.
  Магазин показывается только с включённым каталогом. Есть обычные href и fallback
  к контактам при отключённом JS или неподдерживаемом dialog.
- Полупрозрачная подложка, небольшая тень, SVG, подписи, активность раздела,
  safe-area, backdrop-filter с непрозрачным fallback и reduced motion.
  Десктопная нижняя панель скрыта. Используются текущие токены; предложенная
  индиго/янтарная палитра без утверждения глобально не применялась.
- Внизу страницы зарезервировано место. При фокусе в текстовом поле мобильная
  панель скрывается до завершения ввода, не изменяя резервный отступ страницы.
  Реальную экранную клавиатуру и отсутствие перекрытий ещё нужно проверить на устройстве.
- Контактный Bottom Sheet на native dialog: overlay, X, Escape, Tab/Shift+Tab,
  возврат фокуса, блокировка и восстановление прокрутки, закрытие на desktop/pagehide.
- Общее modal-dialog.js используется sheet и существующим off-canvas меню.
  Одновременно активна одна модальная панель; повторные нажатия не создают новые
  обработчики/таймеры, а фон/фокус не блокируются двумя независимыми механизмами.
- ContactChannels централизует прежние два телефона и sale@denors.ru для footer/sheet.
  CONTACT_TELEGRAM_URL, CONTACT_MAX_URL, CONTACT_VK_URL принимают только заполненные
  HTTPS URL без credentials; пустые каналы скрыты. WhatsApp не добавлен.
  Непроверенные ссылки не придуманы. Управление контактами в админке — позже.

## Проверки и практические ограничения

- 32 Day 15 form/contact/service checks — PASS.
- 36 estimate/cart isolation/database/UX checks — PASS; 33 прежних cart DB checks — PASS.
  Проверочные записи удалены, таблицы каталога и заказов в тесте смет не менялись.
- 19 настоящих локальных HTTP checks: cookie/session, две формы/списка, CSRF,
  field errors/экранирование, PRG, HEAD, MIME CSS/JS — PASS. Новые заказы не создавались.
- 15 Node modal logic checks: focus/scroll/reentrancy/Escape/reduced motion/pagehide
  — PASS. Это моделирование DOM-событий, не тест реального браузера/inert/диктора.
- 7340 product DB и 1067 category DB — PASS. SEO-аудит: 515 прямых страниц, 30
  согласованных 301, 3442 checks, technical_errors=[], 2 live missing, 4 content pending,
  release_ready=false. В аудите функциональные cart/estimate не выдаются за SEO-контент.
- 27 прежних routing HTTP и 35 blog HTTP/Schema/canonical checks локально — PASS.
- PHP lint 105 файлов, JS syntax, Bash syntax, CSS-токены/правила, локальные ссылки
  документации и git diff --check — PASS. Остальные регрессии: 410 blog, 143 information,
  15 application, 748 routing, 22 catalog, 22 product, 38 search, 2284 import,
  340 categories, 12 SiteUrl, 42 cart — PASS. Только статус Дня 15 продвинут, остальные
  29 сохранены.
- Браузерную проверку пытались провести Computer Use. Инструмент остановил её:
  контроль URL для выбранного Windows-браузера не поддерживается. UI-автоматизация
  после остановки не продолжалась; автоматический visual PASS не заявляется.
- Lighthouse, реальные устройства/экранная клавиатура и полный WCAG-аудит не пройдены.
  Окончательная приёмка Дня 15 не закрыта.

## Локальная настройка

С настроенной разрешённой локальной БД:

```bash
php scripts/estimate/setup.php
php tests/day15.php
php tests/cart-database.php
php tests/estimate-database.php
node tests/modal-dialog.mjs
```

После setup задать ESTIMATES_ENABLED=1 при CATALOG_ENABLED=1/COMMERCE_ENABLED=1.
По умолчанию ESTIMATES_ENABLED=0. Создания таблицы из web-запроса нет; CREATE IF NOT
EXISTS не удаляет существующие заявки. Кодовый rollback не является rollback БД.
Хранить таблицу заявок и её backups приватно, не в публичной папке и не в Git.

Для запущенного локального сервера с этими флагами:
`python tests/http-day15.py http://127.0.0.1:8117`. Скрипт разрешает только localhost,
не создаёт сохранённые заказы и не отправляет сообщения.

## Обновление Timeweb

В локальном Git Bash из корня проекта после локального коммита:

```bash
git push -u origin feature/day15-commerce-ux
bash scripts/estimate/staging.sh
```

Нужен прежний SSH-agent с denors_timeweb. Скрипт запускает существующий code deploy,
под lock создаёт только denors_estimates в разрешённой staging БД, выполняет проверки
корзины/сметы с удалением их собственных тестовых записей и последним шагом включает
ESTIMATES_ENABLED. Товары/категории не переимпортируются, production не затрагивается.
Схему релизов/public_html и прежние проверки deploy не меняли; новый pure тест
подключён к существующему activation. Linux self-test выполнится при deploy,
в этой задаче удалённо не запускался. Новая версия на Timeweb не установлена.

Чтобы скрыть смету, вернуть ESTIMATES_ENABLED=0 в общей staging .env; существующие
заявки/таблицу не удалять. Не добавлять реальные контакты клиентов для тестов.

## Ручная приёмка в Chrome DevTools

1. Device Toolbar: 320/360/375/390/400/430/768/1024 px. Проверить «Купить» и смету
   с выбранным количеством, перенос названий, нижнюю панель, footer и desktop.
2. Открыть hamburger → закрыть X/Escape/overlay. Открыть Связаться → повторить;
   Tab/Shift+Tab остаются внутри, фокус возвращается к нужной кнопке. Быстро нажать
   несколько раз, сменить breakpoint: нет двойных overlay/зависшего scroll-lock.
3. Прокрутить страницу перед открытием, закрыть panel: позиция сохранена. Проверить
   системную кнопку Back. Панель не перекрывает поля/submit, особенно с клавиатурой
   iOS/Android и safe-area. При отключённом JS ссылка Связаться ведёт в footer.
4. Добавить разное количество одного товара в корзину/смету. Изменять/удалять/сохранять
   их по очереди: другой список неизменен. Товар без цены и услуги не дают ложного итога.
5. Ошибочный телефон/имя/согласие/тип объекта: значения сохранены, сводка ведёт к полю,
   поле помечено и связано с текстом ошибки. Валидная тестовая заявка сохраняется
   один раз; refresh/повторная отправка не создают дубликат.
6. Console/Network: нет JS/CSS ошибок, POST/303/GET, noindex/no-store; cookies HttpOnly,
   SameSite=Lax и Secure на HTTPS. Квитанция недоступна в другой приватной сессии.
7. Перед рабочими уведомлениями отдельно настроить адрес/SMTP и политику обработки
   данных. Сейчас UI прямо говорит, что компания не получала уведомление.

## Оставшиеся задачи

- Ручная визуальная/клавиатурная/device-приёмка и Lighthouse; устранить найденное.
- Подтверждённые Telegram/MAX/VK, если нужны; другие услуги/тарифы только по данным владельца.
- Реальная почта заказов/смет после отдельной безопасной настройки и проверки доставки.
- Админка остаётся в Днях 16–20. День 16 не начинался, production не менялся.


## Изменённые файлы

- `.env.example`
- `README.md`
- `app/Application.php`
- `app/Commerce/Cart.php`
- `app/Commerce/Customer.php`
- `app/Commerce/OrderRepository.php`
- `app/Commerce/ProductSelection.php`
- `app/Commerce/ValidationException.php`
- `app/Controllers/CartController.php`
- `app/Controllers/EstimateController.php`
- `app/Estimate/EstimateFlow.php`
- `app/Estimate/EstimateRepository.php`
- `app/Support/ContactChannels.php`
- `bootstrap/app.php`
- `config/estimate-services.php`
- `database/schema/estimates.sql`
- `docs/architecture.md`
- `docs/day15-ux.md`
- `docs/project-spec.md`
- `docs/requirements-update-2026.md`
- `docs/roadmap.md`
- `public/assets/css/commerce.css`
- `public/assets/css/mobile-bar.css`
- `public/assets/js/mobile-bar.js`
- `public/assets/js/mobile-navigation.js`
- `public/assets/js/modal-dialog.js`
- `resources/views/components/cart-body.php`
- `resources/views/components/checkout-body.php`
- `resources/views/components/contact-links.php`
- `resources/views/components/customer-fields.php`
- `resources/views/components/form-errors.php`
- `resources/views/components/mobile-bar.php`
- `resources/views/components/selection-lines.php`
- `resources/views/components/site-footer.php`
- `resources/views/components/site-header.php`
- `resources/views/components/site-nav-links.php`
- `resources/views/components/site-styles.php`
- `resources/views/pages/commerce.php`
- `resources/views/pages/estimate.php`
- `resources/views/pages/product.php`
- `scripts/deploy/activate-staging.sh`
- `scripts/estimate/setup.php`
- `scripts/estimate/staging.sh`
- `scripts/import/configure-staging.php`
- `tests/day15.php`
- `tests/estimate-database.php`
- `tests/http-day15.py`
- `tests/modal-dialog.mjs`
