# Единый вход, регистрация, выход и восстановление пароля

Единый сценарий аутентификации для покупателей (`users.role = 'user'`) и администратора (`users.role = 'admin'`): вход, регистрация покупателей, выход, сброс пароля по ссылке из письма, а также смена пароля и email администратора в админке.

---

## Участники и роли

| Кто | Что может |
|---|---|
| Гость | Страницы `/login`, `/register`, `/forgot-password`, `/reset-password/{token}`; при попытке открыть `/admin` или `/account` перенаправляется на `/login` с сохранением адреса возврата |
| Покупатель (`users.role = 'user'`) | Вход и автоматический редирект в `/account`; доступ к личному кабинету (`.docs/product/logic/customer-account.md`); попытка открыть `/admin` отдаёт 404 |
| Администратор (`users.role = 'admin'`) | Вход и автоматический редирект в `/admin`; всё, что под `/admin`: управление каталогом, заказами, планировщиком, контентом, файлами, бэкапами, смена пароля и email |

Первый администратор создаётся автоматически миграцией (см. ниже). При регистрации на `/register` роль всегда задаётся сервером как `'user'`.

---

## Маршруты

| URL | Метод | Контроллер | Доступ |
|---|---|---|---|
| `/login` | GET, POST | `app/controllers/auth/login.php` | Гость; вошедшего сразу ведёт в `/admin` (`admin`) или `/account` (`user`) |
| `/register` | GET, POST | `app/controllers/auth/register.php` | Гость; вошедшего ведёт в `/admin` или `/account` |
| `/logout` | POST | `app/controllers/auth/logout.php` | Любой с валидным CSRF; GET → 404; редирект на главную `/` |
| `/forgot-password` | GET, POST | `app/controllers/auth/forgot-password.php` | Любой |
| `/reset-password/{token}` | GET, POST | `app/controllers/auth/reset-password.php` | Любой с действующей ссылкой |
| `/admin/password` | GET, POST | `app/controllers/admin/password.php` | Админ |
| `/admin/email` | GET, POST | `app/controllers/admin/email.php` | Админ |

Защита админки стоит первой строкой под-роутера `app/controllers/admin/index.php`: `requireAdmin()`. Защита личного кабинета — первой строкой `app/controllers/account/index.php`: `requireCustomer()`.

---

## Первый администратор

1. Данные — константы `ADMIN_INITIAL_EMAIL` и `ADMIN_INITIAL_PASSWORD`
   в `config/app.php` (по умолчанию `admin@site.com` / `123456`).
2. Миграция `database/migrations/2026_09_20_000100_seed_initial_admin.php`
   при накатывании (`php migrate.php`) вставляет админа с `password_hash()`
   от пароля из константы — но только если в `users` нет ни одной записи.
3. Дальше пароль живёт только в БД. Правка констант на существующего
   админа не влияет.

**Дефолтный пароль меняется сразу после первого входа на боевом сайте** —
`/admin/password`, шаг 8 чеклиста выкладки (`.docs/app/deployment.md`).

---

## Сценарий: единый вход (`/login`)

1. Гость нажимает иконку профиля в шапке сайта («Войти» → `/login`), ссылку «Вход» в подвале или открывает закрытый URL (`/admin` или `/account`). В последнем случае `requireAuth()` запоминает путь в `$_SESSION['auth_return_to']` и ведёт на `/login`.
2. Пользователь вводит email и пароль. Email приводится к нижнему регистру.
3. Валидатор `validateLoginData()`: email не пустой и корректный, пароль не пустой.
4. Проверка блокировки `isLoginLocked()`: если для пары email + IP за последние
   15 минут было 5 и больше неудачных попыток — отказ с сообщением
   «Слишком много неудачных попыток…», пароль не проверяется.
5. `attemptLogin()` сверяет пароль через `password_verify()`.
   - Неверно → запись в `login_attempts`, сообщение «Неверный email или пароль».
     Текст одинаковый для несуществующего email и неверного пароля; хеш
     проверяется и для несуществующего email, чтобы время ответа не выдавало
     наличие адреса.
   - Верно → попытки этой пары email + IP удаляются.
6. `loginUser()` делает `session_regenerate_id(true)` и кладёт в сессию
   `auth = {user_id, email, role, name}`.
7. Роль определяется только по найденному пользователю. `pullAuthReturnPath()` возвращает сохранённый внутренний путь (`a-z0-9/_-`) с опциональной query-строкой (пересобранной через `parse_str()` / `http_build_query()`; внешние адреса, `//`, `\` и переносы строк отбрасываются), не пускает покупателя на `admin/…` и администратора на `account/…`:
   - `admin` → сохранённый путь или `/admin`;
   - `user` → сохранённый путь (кроме `admin/…`) или `/account`.

## Сценарий: регистрация покупателя (`/register`)

1. На `/login` есть ссылка «Зарегистрироваться» → `/register`.
2. Поля формы: имя, email, пароль, повтор пароля, чекбокс согласия на обработку персональных данных (ссылка на `/pages/data-consent`).
3. `validateRegisterData()` проверяет имя (не пустое, до 100 символов), формат и длину email (до 255 символов), пароль (`≥ 4` символов) и совпадение повтора, наличие согласия.
4. `isUserEmailTaken()` проверяет уникальность email: если адрес уже занят, форма возвращает ошибку «Этот email уже зарегистрирован» и ссылки «Войти» и «Восстановить пароль».
5. При ошибках введённые имя, email и отметка согласия сохраняются в форме (пароли очищаются).
6. При успехе `createUser()` создаёт запись с ролью `'user'` (роль задаётся только сервером), `loginUser()` сразу авторизует покупателя и перенаправляет через `pullAuthReturnPath('account')` (например, обратно на `/planner?draft=1` или в `/account`) с flash-сообщением.

## Перенос списков гостя при входе

Сразу после `loginUser()` вход, регистрация и сброс пароля вызывают
`mergeGuestListsIntoAccount()` из `app/services/guest-lists.php`: избранное и сравнение
из сессии переезжают в аккаунт покупателя. Для администратора функция ничего не делает.
Если перенести списки не удалось, вход всё равно выполняется. Правила —
`.docs/product/logic/favorites.md` и `.docs/product/logic/compare.md`.

## Сценарий: выход (`POST /logout`)

Кнопка «Выйти» в личном кабинете или в топбаре админки — POST-форма с CSRF на `/logout`. `logoutUser()` удаляет `auth` и черновик проекта `trip_draft` из сессии и меняет её ID. Редирект на главную `/` с flash-сообщением «Вы вышли из аккаунта».

---

## Сценарий: «Забыли пароль?»

1. Ссылка «Забыли пароль?» на форме входа → `/forgot-password`.
2. Вводится email, `validateForgotPasswordData()` проверяет формат.
3. `requestPasswordReset()`:
   - адреса в базе нет → ничего не происходит;
   - пользователю за последний час уже отправлено 3 письма → ничего не происходит (защита от рассылки на чужой адрес);
   - иначе все прежние неиспользованные ссылки гасятся, генерируется токен `bin2hex(random_bytes(32))`, в `password_resets` пишется его SHA-256 и срок `now + 60 минут`, письмо уходит через `sendMail()`.
4. Ответ всегда одинаковый: «Если адрес … зарегистрирован, на него ушло письмо…». По нему нельзя узнать, есть ли адрес в системе.

## Сценарий: новый пароль по ссылке (`/reset-password/{token}`)

1. `findPasswordResetByToken()` проверяет формат токена (64 hex-символа) и ищет по хешу действующую запись: не использована и не истекла.
2. Ссылка недействительна → страница «Ссылка не работает» с кнопкой «Запросить новую ссылку».
3. Ссылка действует → форма: новый пароль и повтор (`validateNewPasswordData()`).
4. `completePasswordReset()` → `changeUserPassword()`: новый хеш и отмена всех неиспользованных ссылок пользователя, включая текущую.
5. `loginUser()` сразу авторизует пользователя и переводит по роли: `admin` → `/admin`, `user` → `/account`.

## Сценарий: смена пароля и email в админке

1. `/admin/password` — текущий пароль, новый, повтор (`validatePasswordChangeData()`, `checkUserPassword()`, `changeUserPassword()`, `session_regenerate_id(true)`), редирект на `/admin`.
2. `/admin/email` — новый email, текущий пароль (`validateEmailChangeData()`, `isEmailTakenByOtherUser()`, `checkUserPassword()`, `changeUserEmail()`, `setCurrentUserEmail()`), уведомление на прежний адрес, редирект на `/admin`.

---

## Требования к паролю

Одно: не короче `PASSWORD_MIN_LENGTH` = 4 символов (`app/validators/AuthValidator.php`). Хранится только `password_hash()` с `PASSWORD_DEFAULT`.

---

## Таблицы

| Таблица | Зачем |
|---|---|
| `users` | email, хеш пароля, роль (`admin` \| `user`), `name`, `phone` |
| `password_resets` | хеш токена, срок, отметка использования |
| `login_attempts` | неудачные входы для блокировки; записи старше суток чистятся при каждой новой неудаче |

Колонки — в `.docs/app/database-schema.md`.

---

## Где что лежит

| Слой | Файлы |
|---|---|
| Ядро | `app/core/auth.php` — сессия: `loginUser`, `logoutUser`, `isLoggedIn`, `isAdmin`, `isCustomer`, `currentUserId`, `currentUserEmail`, `currentUserName`, `setCurrentUserEmail`, `setCurrentUserName`, `requireAuth`, `requireAdmin`, `requireCustomer`, `rememberAuthReturnUrl`, `pullAuthReturnPath` |
| Сервисы | `app/services/login.php`, `password.php`, `password-reset.php`, `email-change.php`, `mail.php`, `smtp-transport.php` |
| Модели | `app/models/users.php`, `password_resets.php`, `login_attempts.php` |
| Валидатор | `app/validators/AuthValidator.php` |
| Контроллеры | `app/controllers/auth/{login,register,logout,forgot-password,reset-password}.php`, `app/controllers/admin/{password,email}.php` |
| Шаблоны | `templates/pages/auth/{login,register,forgot-password,reset-password}.tpl`, `templates/admin/pages/{password,email}.tpl`, `templates/admin/components/password-field.tpl` |
| JS | `public/assets/js/modules/password-toggle.js` — кнопка «показать пароль» |
| CSS | `public/assets/css/blocks/password-field.css`, `public/assets/css/blocks/nav.css` (`.auth-card`), `public/assets/css/sections/account.css` |

---

## Настройки и ограничения

| Что | Где | Значение |
|---|---|---|
| Попыток до блокировки | `LOGIN_MAX_ATTEMPTS`, `app/services/login.php` | 5 |
| Окно блокировки | `LOGIN_LOCK_MINUTES` | 15 минут |
| Срок ссылки сброса | `PASSWORD_RESET_LIFETIME_MINUTES`, `app/services/password-reset.php` | 60 минут |
| Писем сброса на пользователя | `PASSWORD_RESET_MAX_REQUESTS` за `PASSWORD_RESET_WINDOW_MINUTES` | 3 за 60 минут |
| Адрес сайта в письмах | `SITE_URL` в `config/local.php`, читается через `siteUrl()` | не задан — `HOST` |
| Отправитель | Раздел `/admin/smtp`, поле «Адрес отправителя» | `noreply@example.com` |
| Отправка по SMTP | Раздел `/admin/smtp`, выключатель (`.docs/product/logic/mail-settings.md`) | выключена — только лог |

- **`SITE_URL` в продакшене задаётся явно** — в `config/local.php` сервера.
- **Доставка письма.** Письмо всегда пишется в `storage/mail-log/`.
- Блокировка считается по паре email + IP.
- Сессионная cookie: `HttpOnly`, `SameSite=Lax`, `Secure` при HTTPS, `session.use_strict_mode = 1` (`config/app.php`).
