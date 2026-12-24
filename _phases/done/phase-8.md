# Phase 8 — Шапка и подвал магазина, единый вход и кабинет покупателя

## Цель

Покупатель видит полноценные шапку и подвал магазина со всеми разделами,
регистрируется, входит через иконку профиля и смотрит свои заказы в личном
кабинете; администратор входит через ту же страницу и попадает в админку —
роль определяется только по паре email и пароль.

## Порядок реализации

- **Таск 1 — Шапка и подвал по прототипу:** выпадающие меню «Каталог»
  (категории из БД со счётчиком опубликованных товаров) и «Экипировка»
  в `.store-header`; иконка профиля вместо пункта «Админка»; мобильное меню
  с входом/кабинетом, переключателем темы и CTA «Собрать экипировку»;
  подвал на 4 колонки + юридические ссылки; убрать «Панель управления»
  из подвала; миграция данных — служебные страницы «О NORDWAY»,
  «Доставка и оплата», «Гарантия и возврат».
- **Таск 2 — Единый вход и регистрация:** `/login`, `/forgot-password`,
  `/reset-password` переезжают из админского шаблона в витрину (каркас
  магазина + `.auth-card`); после входа `admin` → `/admin`, `user` →
  `/account`; новая страница `/register`; миграция `users.name`, `users.phone`;
  выход ведёт на главную.
- **Таск 3 — Личный кабинет покупателя:** миграция `orders.user_id`;
  заказ вошедшего покупателя привязывается к нему, форма оформления
  заполняется из профиля; `/account` (сводка и список заказов),
  `/account/orders/{number}` (состав и статус), `/account/profile`
  (имя, телефон), `/account/password` (смена пароля).

Вёрстка всех тасков — через `frontend-design`, финальная проверка — `design-slop`.

## Публичная часть

| Маршрут | Описание |
| ------- | -------- |
| шапка всех публичных страниц | Навигация: дропдаун «Каталог» (Весь каталог + 6 категорий со счётчиками), дропдаун «Экипировка» (Умный планировщик, Подбор по маршруту → `/#activities`, Сравнение); действия: поиск, тема, сравнение, **профиль**, корзина, бургер. Иконка профиля: гость → `/login`, покупатель → `/account`, админ → `/admin`; `aria-label` по состоянию («Войти», «Личный кабинет», «Панель управления») |
| мобильное меню | Главная, Каталог, Умный планировщик, Сравнение, Корзина, «Войти» / «Личный кабинет» / «Панель управления»; внизу — «Переключить тему» и «Собрать экипировку» → `/planner` |
| подвал всех публичных страниц | Бренд и слоган; «Каталог» — категории из БД; «Экипировка» — Подбор экипировки, Сравнение товаров, Новинки (`/catalog?sort=new`); «Покупателям» — Личный кабинет / Вход, Корзина, Доставка и оплата, Гарантия и возврат; «О компании» — О NORDWAY; снизу © год и ссылки на «Политику конфиденциальности» и «Пользовательское соглашение». **Ссылки «Панель управления» нет** |
| `/login` | Единая форма входа для покупателя и администратора в каркасе витрины. Роль определяется по найденному пользователю: `admin` → возврат по `pullAuthReturnPath()` или `/admin`; `user` → возврат (кроме путей `admin/…`) или `/account`. Ссылки «Забыли пароль?» и «Зарегистрироваться». Блокировка перебора — как сейчас |
| `/register` | Регистрация покупателя: имя, email, пароль, повтор пароля, согласие с политикой (ссылка на `/pages/data-consent`); создаётся `users.role = 'user'`, сразу вход и переход в `/account`. Занятый email — ошибка с предложением войти или восстановить пароль |
| `/forgot-password`, `/reset-password` | Тот же сценарий восстановления, но в каркасе витрины; работает для обеих ролей |
| `POST /logout` | Выход для обеих ролей → главная с flash «Вы вышли из аккаунта» |
| `/account` | Только покупатель (гость → `/login` с возвратом, админ → `/admin`): приветствие, email, телефон, список заказов (номер, дата, статус бейджем, сумма) со ссылками, пустое состояние со ссылкой в каталог, кнопка «Выйти» |
| `/account/orders/{number}` | Заказ текущего покупателя: позиции с вариантами, доставка, оплата, итог, статус. Чужой или несуществующий номер — 404 |
| `/account/profile` | Изменение имени и телефона (POST + CSRF, PRG) |
| `/account/password` | Смена пароля: текущий, новый, повтор (переиспользовать `validatePasswordChangeData()`) |
| `/checkout` | Для вошедшего покупателя имя, телефон и email подставляются из профиля; заказ сохраняется с `user_id` |

## Админка

| Маршрут | Описание |
| ------- | -------- |
| `/admin/*` | Без изменений интерфейса. Покупатель, открывший `/admin`, получает 404 (`requireAdmin()`); выход из сайдбара ведёт на главную |
| `/admin/orders/{id}` | Если заказ сделан из аккаунта — пометка «Зарегистрированный покупатель» рядом с email |

## База данных

| Таблица | Изменения |
| ------- | --------- |
| `users` | + `name TEXT NOT NULL DEFAULT ''`, + `phone TEXT NOT NULL DEFAULT ''` (роль `user` в `CHECK` уже есть) |
| `orders` | + `user_id INTEGER REFERENCES users(id) ON DELETE SET NULL`, индекс `idx_orders_user` |
| `pages` | данные: опубликованные страницы `about` («О NORDWAY»), `delivery` («Доставка и оплата»), `warranty` («Гарантия и возврат») с короткой заготовкой текста — вставляются, только если slug свободен |

Миграции:
- `database/migrations/2026_12_18_100000_add_profile_to_users.sql`
- `database/migrations/2026_12_18_101000_add_user_to_orders.sql`
- `database/migrations/2026_12_18_102000_seed_store_info_pages.php`

Гостевые заказы, оформленные раньше на тот же email, к аккаунту **не**
привязываются: email не подтверждается, иначе по чужому адресу можно было бы
увидеть чужие заказы.

## Прототипы

Источник — `.docs/product/prototype-map.md`.

**Страницы:**

- `prototypes/home.html` (а также `catalog.html`, `product.html`, `planner.html` —
  шапка и подвал общие) → общие `templates/partials/header.tpl`, `footer.tpl`
  - блоки: `.store-header--page`, `.store-header__nav-list`,
    `.store-header__nav-item[data-dropdown]`, `.store-header__nav-trigger`,
    `.store-header__nav-chevron`, `.store-header__dropdown`,
    `.store-header__dropdown-link`, `.store-header__dropdown-meta`,
    `.store-header__actions`, `.store-header__icon-action`,
    `.store-header__action-desktop`, `.mobile-nav`, `.mobile-nav__list`,
    `.mobile-nav__footer`; `.store-footer--page`, `.store-footer__grid`,
    `.store-footer__brand`, `.store-footer__tagline`, `.store-footer__col-title`,
    `.store-footer__list`, `.store-footer__link`, `.store-footer__bottom`,
    `.store-footer__legal`
  - иконка профиля — SVG «Личный кабинет» из шапки в `prototypes/ui/app-components.html`
    (секция `site_header`)
  - переходы, которых нет в фазе: «Журнал», «Готовые комплекты», «Избранное»,
    соцсети VK/TG/YT — **не выводятся** (нет страниц и реальных аккаунтов)
- `prototypes/admin/login.html` — **больше не используется** для `/login`:
  вход переезжает в витрину. Из него берутся только тексты ошибок, `.password-field`
  с переключателем `[data-password-toggle]`
- **`/login`, `/register`, `/forgot-password`, `/reset-password` — отдельных
  прототипов нет.** Собираются из `prototypes/ui/general.html`, секция
  «Формы авторизации» (`login, register, forgot_password`): `.auth-card`,
  `.auth-card__title`, `.auth-card__subtitle`, `.auth-card__form`, `.field`,
  `.field__label`, `.input`, `.password-field`, `.btn--primary.btn--full`,
  внутри `.store-section` каркаса витрины
- **`/account`, `/account/orders/{number}`, `/account/profile`, `/account/password`
  — прототипов нет.** Собираются из дизайн-системы: `.store-section`,
  `.page-breadcrumbs`, `.card`, `.table` / `.table-scroll`, `.badge` (статусы
  `--info`, `--warning`, `--success`, `--error`), `.cart-item` и `.order-summary`
  для состава заказа, `.empty-state`-логика по образцу `.catalog-empty`,
  `.tabs.tabs--underline` для навигации кабинета («Заказы», «Профиль», «Пароль»)

**Компоненты (все уже есть в `assets/css/blocks/`):** `store-shell.css`,
`nav.css` (`.store-header`, `.store-footer`, `.auth-card`, `.tabs`, `.breadcrumbs`),
`password-field.css`, `input.css`, `button.css`, `badge.css`, `card.css`,
`table.css`, `app-components.css` (`.cart-item`, `.order-summary`), `alert.css`.
Новый файл — только секция `assets/css/sections/account.css` (раскладка
страниц входа и кабинета).

**JS-модули:**
- `store-nav.js` — дропдауны `[data-dropdown-toggle]` и мобильное меню уже есть;
  проверить закрытие по `Esc` и клику вне, `aria-expanded`
- `theme-toggle.js` — второй `[data-theme-toggle]` в мобильном меню
- `password-toggle.js` — «глазик» на полях пароля
- Новых модулей нет.

Вёрстку, CSS-классы и структуру разметки брать из прототипов напрямую.
Если прототипа нет — придерживаться дизайн-системы (`prototypes/ui/` — `ui.html`,
`general.html`, `app-components.html`).

## Файлы для создания

**Таск 1 — Шапка и подвал**
- [ ] `app/helpers/store-layout.php` — `getStoreNavCategories()` (один запрос
      за запрос страницы через статический кэш, вызывает
      `getCategoriesWithPublishedCount()`), `getProfileLink()` → `['url', 'label']`
      по роли; подключение там же, где подключаются хелперы
- [ ] `templates/partials/header.tpl` — дропдауны, иконка профиля, мобильное меню;
      убрать пункт «Админка»
- [ ] `templates/partials/footer.tpl` — 4 колонки, юридические ссылки, без
      «Панели управления»
- [ ] `database/migrations/2026_12_18_102000_seed_store_info_pages.php`
- [ ] `assets/css/blocks/store-shell.css` — только если нужны правки
      (например, `.store-footer__grid` на 5 колонок → 4)
- [ ] `assets/js/modules/store-nav.js` — только при найденных проблемах дропдаунов

**Таск 2 — Единый вход и регистрация**
- [ ] `database/migrations/2026_12_18_100000_add_profile_to_users.sql`
- [ ] `app/models/users.php` — `createUser()`, `updateUserProfile()`, `isUserEmailTaken()`
- [ ] `app/validators/AuthValidator.php` — `validateRegisterData()`
- [ ] `app/core/auth.php` — `loginUser()` хранит `name`; `isCustomer()`,
      `requireCustomer()` (гость → `/login`, админ → `/admin`);
      `pullAuthReturnPath()` не возвращает покупателя в `admin/…`
- [ ] `app/controllers/auth/login.php` — редирект по роли, шаблон витрины
- [ ] `app/controllers/auth/register.php` (новый)
- [ ] `app/controllers/auth/logout.php` — редирект на главную, общий flash
- [ ] `app/controllers/auth/forgot-password.php`, `reset-password.php` — шаблоны витрины
- [ ] `config/routes.php` — `register`, `account`
- [ ] `templates/pages/auth/login.tpl`, `register.tpl`, `forgot-password.tpl`,
      `reset-password.tpl`
- [ ] удалить `templates/admin/pages/auth/*.tpl` после переезда
- [ ] `assets/css/sections/account.css` + подключение в `assets/css/main.css`

**Таск 3 — Личный кабинет**
- [ ] `database/migrations/2026_12_18_101000_add_user_to_orders.sql`
- [ ] `app/models/orders.php` — `user_id` в `createOrder()`,
      `getOrdersByUserId()`, `getUserOrderByNumber(int $userId, string $number)`
- [ ] `app/controllers/account/index.php` (под-роутер, первой строкой
      `requireCustomer()`), `view.php`, `order.php`, `profile.php`, `password.php`
- [ ] `app/controllers/checkout/form.php` — подстановка профиля и `user_id`
- [ ] `templates/pages/account/view.tpl`, `order.tpl`, `profile.tpl`, `password.tpl`
- [ ] `templates/admin/pages/orders/view.tpl` — пометка зарегистрированного покупателя

**Документация (в том же таске, где появляется логика)**
- [ ] `.docs/product/logic/admin-auth.md` → единый вход (переименовать сценарий
      или описать в нём обе роли) + строка в `CLAUDE.md`
- [ ] `.docs/product/logic/customer-account.md` (новый) — регистрация, кабинет,
      привязка заказов + строка в таблице «Бизнес-логика» в `CLAUDE.md`
- [ ] `.docs/product/logic/cart-checkout.md` — `user_id`, подстановка профиля
- [ ] `.docs/product/users.md` — роли Гость / Покупатель / Администратор и матрица доступа
- [ ] `.docs/app/database-schema.md` + `php bin/dump-schema.php`
- [ ] `.docs/product/prototype-map.md` — отличия шапки и подвала, `/login`
      вместо `admin/login.html`, страницы без прототипа
- [ ] `.docs/design/system/design-system.md` — `sections/account.css`, иконка профиля

## Что НЕ входит в фазу

- Сохранённые проекты путешествий и избранное (отдельные фичи после кабинета)
- Подтверждение email при регистрации, вход по OTP, «Запомнить меня», вход через соцсети
- Привязка старых гостевых заказов по email, повтор заказа, отмена заказа покупателем
- Смена email покупателем, удаление аккаунта
- Раздел «Покупатели» в админке
- Перенос списка сравнения из сессии в аккаунт
- Журнал, готовые комплекты, соцсети в подвале — не выводятся до появления
- Email-уведомления о заказе

## Важные правила

- Следовать `.docs/app/architecture-rules.md` и `.docs/app/ARCHITECTURE.md`
- Следовать `.docs/specs/` для PHP, JS, CSS, HTML
- SQL только в models, логика не в шаблонах; шаблон шапки/подвала берёт данные
  только через хелпер `store-layout.php`, без прямых вызовов моделей
- Все формы — POST + `csrfField()` / `verifyCsrfToken()`, PRG через `redirectTo()`;
  пароль — только `password_hash()` / `password_verify()`, `session_regenerate_id()`
  при входе и регистрации
- Роль задаётся только сервером (`'user'` при регистрации) — никогда из `$_POST`
- Заказ в кабинете ищется строго по паре `user_id` + `number`
- Сообщение о неверной паре при входе — одно для всех случаев, как сейчас
- Шаблоны админки — только в `templates/admin/{pages,components,partials}/`,
  публичные — в `templates/{pages,components,partials}/`. Страницы входа после
  фазы — публичные (`templates/pages/auth/`)
- Схема — только миграциями, `schema.sql` — через `php bin/dump-schema.php`
- Не трогать файлы вне раздела «Файлы для создания»

## Definition of Done

- [ ] Шапка на всех публичных страницах совпадает с прототипом: дропдауны «Каталог»
      (категории и счётчики из БД) и «Экипировка» открываются кликом и с клавиатуры,
      закрываются по `Esc` и клику вне; пункта «Админка» нет
- [ ] Иконка профиля: гость → `/login`, покупатель → `/account`, админ → `/admin`
- [ ] Подвал содержит 4 колонки и юридические ссылки, все ссылки ведут на рабочие
      страницы (нет 404); «Панели управления» в подвале нет
- [ ] `/login` в стиле магазина: `admin@site.com` / `123456` → `/admin`;
      зарегистрированный покупатель → `/account`; неверная пара — одна ошибка;
      после 5 неудач вход блокируется
- [ ] Регистрация создаёт пользователя с ролью `user` и сразу входит; занятый email
      и несовпадающие пароли дают ошибки у полей, введённые данные не теряются
- [ ] Покупатель на `/admin` получает 404; гость на `/account` уходит на `/login`
      и после входа возвращается в `/account`
- [ ] Восстановление пароля работает для покупателя и админа
- [ ] Заказ, оформленный покупателем, виден в `/account` и открывается
      в `/account/orders/{number}`; чужой номер — 404; гостевой заказ в кабинет не попадает
- [ ] Форма оформления заполнена данными профиля; изменение профиля и смена
      пароля работают
- [ ] Выход возвращает на главную, иконка профиля снова ведёт на `/login`
- [ ] Все три миграции применяются `php migrate.php` без ошибок; `schema.sql`
      и `database-schema.md` актуальны
- [ ] Шапка, подвал, мобильное меню, `/login`, `/register`, `/account/*` корректны
      на 375 / 768 / 1280 / 1440 px и в тёмной теме, без JS-ошибок в консоли
      (проверено Playwright), прошли `design-slop`
- [ ] В `features.md` отмечен `[x]` «Личный кабинет покупателя»
