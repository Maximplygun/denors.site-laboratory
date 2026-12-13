# День 16 — авторизация и роли

**Приёмка 13.12.2026:** владелец обновил Timeweb до 40736dd, создал свой аккаунт,
подтвердил вход (скриншот administrator), журнал, выход и повторный вход, затем
сообщил «все сделано переходим к дню 17». День 16 принят, DONE в своём объёме.
Ниже — исторический отчёт реализации; текущий этап — [День 17](day17-admin-catalog.md).

11.12.2026. По прямому разрешению владельца начат следующий день. Исходный Git
чистый, feature/day15-commerce-ux, 2c742df. Ветка: feature/day16-admin-auth.
День 15 не закрыт автоматически; его staging/device/почта остаются в отчётах.
День 16 IN PROGRESS до приёмки Timeweb, День 17 не начат. Production не изменён.

## Реализация

- ADMIN_ENABLED=0: служебные маршруты отсутствуют. При 1: GET/POST /admin/login/,
  GET /admin/, POST /admin/logout/, GET /admin/security/. Старые SEO URL сохранены.
- DENORSADMIN — отдельные native PHP cookie/сессия: path=/admin/, HttpOnly,
  SameSite=Strict, Secure в staging независимо от origin. Файлы в
  storage/sessions/admin вне public, в существующем shared storage релизов.
  Строгий приём session ID, ротация ID/CSRF при входе/выходе, idle 30 минут,
  absolute 8 часов. Cookie/состав корзины DENORSSESSID не меняются.
- active/role/auth_version читаются из БД на каждом защищённом запросе;
  отключение или смена версии отзывает сессии. Неизвестные роли запрещены.
- Начальная матрица administrator/editor/manager: только панель; журнал только
  administrator. Роли не назначены реальным сотрудникам. Остальные права deny
  by default; редакторы/CRUD остаются на Дни 17–20. Подмена роли в POST игнорируется.
- Вход/выход с CSRF, выход только POST. Общая ошибка для неизвестного/неактивного
  аккаунта и неверного пароля. Bcrypt cost=12; CLI пароль 12–72 байта без NUL,
  с учётом предела bcrypt. Нет регистрации, seed-пользователя/общего пароля.
- Общий DB limiter/FOR UPDATE на 15 минут: 50 проверок/IP, 5/IP+email, 10/email,
  включая успешные. 429 + Retry-After:900. IP только REMOTE_ADDR, не произвольный
  X-Forwarded-For. На Timeweb проверить, не видит ли web-runtime единый proxy IP:
  тогда общий лимит будет разделяться сотрудниками.
- Аудит входов/ошибок/лимитов/выходов/отзыва/отказа прав/CLI create-disable:
  event, actor ID, target ID, UTC. Без паролей/хешей/email/raw IP. Просмотр последних
  50 событий защищён на сервере. No-store/noindex, CSP без JS, frame-ancestors none.
- Таблицы denors_admin_users/audit/login_limits, подготовленные PDO-запросы.
  Каталог/заказы/сметы и их схемы не меняются. Production по-прежнему запрещён bootstrap.

## Проверки и ограничения

45 DB/auth/role/CSRF/session checks и 16 настоящих локальных HTTP checks — PASS:
вход/отказ, ротация ID/CSRF, реальные scoped cookie, обход URL/подмена роли,
idle/absolute expiry, active/auth_version, rate limiting, logout и независимость корзины.
Тестовые аккаунты @day16.invalid и их лимиты удаляются. Аудит остаётся намеренно:
тесты не удаляют security events, включая параллельные. В журнале будут события проверки.

Login проверен в Chrome через CDP на 320/768/1440: переполнения/ошибок console нет,
скриншоты просмотрены. Маленькое окно Chrome сначала обрезало viewport; корректная
проверка выполнена через явный Emulation.setDeviceMetricsOverride.
Регрессии: 33 cart DB, 48 estimate DB, 32 day15, 748 routing, 15 application — PASS.
PHP lint/JS/CSS и остальная применимая регрессия проверяются перед коммитом.

Итог: PHP lint 116 файлов, Bash syntax, CSS-правила/diff-check — PASS;
42 cart, 143 information, 410 blog, 15 modal logic и 19 прежних HTTP — PASS.
Из 30 строк roadmap продвинут только День 16, остальные 29 сохранены.

Настоящий Timeweb HTTPS/Secure cookie, мобильное устройство/диктор/Lighthouse пока
не проверены. Это не полный аудит безопасности Дня 26. Почта и редакторы не добавлены.
Веб-восстановление пароля/управление сотрудниками не реализованы на этом этапе.

## Локальная проверка

С разрешённой local БД и приватными DENORS_DB_*:

```bash
php scripts/admin/setup.php
php tests/admin-database.php
```

После schema включить ADMIN_ENABLED=1. Локальный HTTP-тест с включённым каталогом/
корзиной: `php tests/http-admin.php http://127.0.0.1:8118` (только APP_ENV=local).

## Обновление Timeweb

В локальном Git Bash из корня проекта после коммита:

```bash
git push -u origin feature/day16-admin-auth
bash scripts/admin/staging.sh
```

Прежний deploy сохраняется; под lock создаются admin-таблицы, проверяется auth,
последним шагом включается ADMIN_ENABLED. Аккаунты скрипт не создаёт. В этой задаче
push/deploy не выполнялись, production не затронут.

Подключиться в интерактивный SSH (пароль админки в чат присылать не нужно):

```bash
ssh -4 -t -i ~/.ssh/denors_timeweb ci11012@vh310.timeweb.ru
```

В SSH Bash на Timeweb создать собственный аккаунт:

```bash
cd /home/c/ci11012/denors.site-laboratory.ru
cd "$(dirname "$(readlink -f public_html)")"
read -rp "Email администратора: " admin_email
read -rs -p "Пароль (12–72 байта): " DENORS_ADMIN_PASSWORD
printf '\n'
export DENORS_ADMIN_PASSWORD
/opt/php83/bin/php scripts/admin/user.php "$admin_email" administrator
unset DENORS_ADMIN_PASSWORD
```

Ввод скрыт; пароль не передаётся аргументом/не попадает в shell history. Существующий
email не перезаписывается. Для других ролей заменить administrator на editor/manager.
Отключение: `/opt/php83/bin/php scripts/admin/user.php "$admin_email" disable`.

Открыть HTTPS технического домена `/admin/login/`, войти, открыть журнал, выйти.
Back/прямой `/admin/` не должны показывать защищённую страницу после выхода.
У editor/manager прямой `/admin/security/` возвращает 403. В DevTools → Cookies
проверить Secure/HttpOnly/SameSite=Strict/path=/admin/ и неизменность cookie магазина.
Проверить корзину/смету. Чтобы скрыть админку, вернуть ADMIN_ENABLED=0 в общей
staging .env; аккаунты/таблицы не удалять. Бэкапы хешей/таблиц держать вне public/Git.

## Файлы

.env.example, app/Application.php, bootstrap/app.php; app/Admin/{AdminSession,
AdminAuth,AdminRepository}.php, app/Controllers/AdminController.php;
database/schema/admin.sql; resources/views/pages/admin.php, public/assets/css/admin.css;
scripts/admin/{setup.php,user.php,staging.sh}, scripts/import/configure-staging.php;
tests/admin-database.php, tests/http-admin.php; README.md, docs/architecture.md,
docs/project-spec.md, docs/roadmap.md, docs/requirements-update-2026.md и этот отчёт.
