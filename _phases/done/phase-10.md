# Phase 10 — Готовые комплекты и их связь с журналом

## Цель

Покупатель находит готовый экспертный комплект на главной или в статье журнала,
открывает его в планировщике, меняет позиции под себя и добавляет в корзину.

## Порядок реализации

- **Таск 1 — Данные, админка и сид:** миграция `kits`, `kit_products`,
  `posts.kit_id`; модель и валидатор; CRUD `/admin/kits`; выбор комплекта
  в форме статьи; 3 демо-комплекта с привязкой к статьям.
- **Таск 2 — Витрина:** `/planner?kit={slug}`, секция «Собрано для приключений»
  на главной, блок комплекта в статье, ссылки в шапке, мобильном меню и подвале.

Сохранённые проекты путешествий — отдельная `_phases/phase-11.md`.

Вёрстка обоих тасков — через `frontend-design`, финальная проверка — `design-slop`.

## Публичная часть

| Маршрут | Описание |
| ------- | -------- |
| `/` | Новая секция `#expert-kits` «Собрано для приключений» между виджетом планировщика и журналом: опубликованные комплекты (до 3) карточками `.expert-kit-card` — подпись с длительностью, название, описание, цена, вес, число позиций, обложка; ссылка → `/planner?kit={slug}`. Нет комплектов — секция не выводится |
| `/journal/{slug}` | Если у статьи есть доступный комплект — блок «Готовый комплект по этому маршруту» между `.article-layout` и «Читайте также»: название, бейдж, параметры маршрута, цена, вес, число позиций, миниатюры товаров; кнопки «Открыть в планировщике» и «Добавить комплект в корзину» |
| `/planner?kit={slug}` | Планировщик с параметрами и составом комплекта. Неизвестный, неопубликованный или пустой комплект — 404 |
| `POST /cart/add-kit` | Существующий маршрут, используется без изменений: `product_id[]`, `return_to`, CSRF |
| шапка, мобильное меню, подвал | Ссылка «Готовые комплекты» → `/#expert-kits` в меню «Экипировка», мобильном меню и колонке «Экипировка» подвала. Выводится, только если есть доступные комплекты |

**Доступный комплект** — `status = 'published'` и хотя бы один опубликованный товар.

### Планировщик в режиме комплекта

- Параметры (`trip_type`, `season`, `experience`, `duration`, `people`, `budget`)
  берутся из комплекта; остальные GET-параметры при `?kit` игнорируются.
- Позиции берутся **из состава комплекта, а не из `planner_rules`**: правила требуют
  не все категории для каждого маршрута, и часть состава иначе пропала бы.
- Группы — по категории товара. В одной категории может быть несколько позиций
  (палатка одна, а горелка и фонарь — обе «Аксессуары»).
- Альтернативы для «Заменить» — `getPlannerCandidates()` по категории, сезону и типу
  маршрута плюс исходный товар комплекта, чтобы к нему можно было вернуться.
  Товары, уже стоящие в других позициях, в окне замены не показываются.
- «Уже есть», пересчёт цены и веса, бюджет и корзина работают как сейчас.
- Над составом — название комплекта и ссылки «Другие комплекты» (`/#expert-kits`)
  и «Подобрать заново» (`/planner`).
- «Пересчитать комплект» в форме параметров — новый подбор по правилам: `kit`
  из адреса уходит. Рядом с кнопкой в этом режиме — пояснение об этом.
- `return_to` формы корзины — `/planner?kit={slug}`.
- Снятые с публикации товары не выводятся и не считаются; если такие есть —
  предупреждение «Часть позиций комплекта сейчас недоступна».

### Цена и вес

- Цена и вес нигде не хранятся, считаются при показе по опубликованным товарам.
- `/cart/add-kit` кладёт в корзину **первый активный вариант** товара, а планировщик
  сейчас показывает базовую цену. У Traverse 65 это 22 490 ₽ против 24 990 ₽,
  у Glacier Pro — 28 990 ₽ против 29 990 ₽. Поэтому цена и вес первого активного
  варианта подставляются одной общей функцией в `app/services/planner.php`
  для комплектов, обычного подбора и альтернатив. Вес варианта не задан —
  берётся вес товара.
- Итог: сумма на главной, в статье, планировщике и корзине совпадает.

## Админка

| Маршрут | Описание |
| ------- | -------- |
| `/admin/kits` | Таблица на каркасе `.admin-shell` по образцу `/admin/products`: обложка, название, тип маршрута и сезон, число позиций, статус, порядок; «Изменить», «Открыть на сайте» (только доступные), «Удалить» |
| `/admin/kits/create`, `/admin/kits/{id}/edit` | Форма на `.admin-form-layout`: название, slug, бейдж, описание, параметры маршрута, бюджет, обложка, товары чекбоксами по категориям, статус, порядок. Ошибки у полей, введённое не теряется |
| `POST /admin/kits/{id}/delete` | Удаление с подтверждением; обложка удаляется через `deleteStoredImage()`, у статей `kit_id` становится `NULL` |
| `/admin/blog/create`, `/admin/blog/{id}/edit` | Поле «Готовый комплект»: «Не выбран» или любой комплект, черновики помечены |

Валидация комплекта: параметры маршрута — по белым спискам и границам из
`config/catalog.php`; товары существуют, без дублей, от 1 до 12 (`KIT_PRODUCTS_LIMIT`).

## База данных

| Таблица | Изменения |
| ------- | --------- |
| `kits` | новая: `id INTEGER PRIMARY KEY AUTOINCREMENT`, `slug TEXT NOT NULL UNIQUE`, `title TEXT NOT NULL`, `description TEXT NOT NULL DEFAULT ''`, `badge TEXT NOT NULL DEFAULT ''`, `trip_type TEXT NOT NULL CHECK (… 'trekking', 'camping', 'mountain', 'roadtrip')`, `season TEXT NOT NULL CHECK (… 'spring', 'summer', 'autumn', 'winter')`, `experience TEXT NOT NULL DEFAULT 'amateur'`, `duration INTEGER NOT NULL`, `people TEXT NOT NULL`, `budget INTEGER NOT NULL`, `image_file_id INTEGER REFERENCES files(id) ON DELETE SET NULL`, `status TEXT NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'published'))`, `sort_order INTEGER NOT NULL DEFAULT 0`, `created_at`, `updated_at`; индекс `(status, sort_order)` |
| `kit_products` | новая: `kit_id INTEGER NOT NULL REFERENCES kits(id) ON DELETE CASCADE`, `product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE`, `sort_order INTEGER NOT NULL DEFAULT 0`, `PRIMARY KEY (kit_id, product_id)`; индекс по `product_id` |
| `posts` | + `kit_id INTEGER REFERENCES kits(id) ON DELETE SET NULL`; индекс по `kit_id` |

Миграция: `database/migrations/2026_12_20_100000_create_kits_and_post_kit.sql`.

- Имена параметров — как в планировщике: `trip_type`, `duration`. `people` — `TEXT`:
  ключи `PLANNER_PEOPLE` — `1`, `2`, `3-4`, `5+`.
- Отдельного ключа слота нет: группа позиции — категория товара.

**Обложка:** пресет `kit_cover` в `config/images.php` — `module => 'kits'`,
версии `thumb` 160×160 и `card` 440×280, минимум 440×280. Строка
`kits.image_file_id` — в `FILE_REFERENCES` (`config/files.php`).

**Демо-комплекты** — `database/seeds/demo-kits.php`:

| Комплект | Параметры | Товары (slug) | Сумма | Обложка (`assets/img/home/`) | Статья |
|---|---|---|---|---|---|
| `weekend` «Выходной в лесу» | trekking, summer, beginner, 3 дня, `1`, 85 000 ₽ | `backpack-nordway-weekend-45`, `tent-nordway-ultralight-2`, `boots-nordway-trail-mid`, `sleeping-bag-nordway-summer-8`, `mat-nordway-air-mat-r38`, `stove-nordway-gas-stove` | 81 940 ₽ | `kit-weekend.webp` | `kareliya-na-vyhodnye-marshrut-dlya-novichkov` |
| `expedition` «Горная экспедиция» | mountain, autumn, pro, 10 дней, `1`, 150 000 ₽ | `backpack-nordway-expedition-80`, `tent-nordway-peak-3`, `boots-nordway-ridge-gtx`, `jacket-nordway-glacier-pro`, `sleeping-bag-nordway-polar-15`, `mat-nordway-air-mat-r38`, `stove-nordway-gas-stove`, `headlamp-nordway-headlamp` | 146 420 ₽ | `kit-expedition.webp` | `altaj-tri-marshruta-na-pervuyu-nedelyu` |
| `camp-comfort` «Семейный автокемпинг» | camping, summer, amateur, 4 дня, `3-4`, 50 000 ₽ | `tent-nordway-family-4`, `stove-nordway-gas-stove`, `cookset-nordway-camp-set`, `headlamp-nordway-headlamp` | 46 460 ₽ | `activity-camping.webp` | `kemping-s-komfortom-kak-bystro-postavit-lager` |

Суммы — для проверки, в сид не записываются. `camp-comfort` — общее снаряжение
лагеря; в описании прямо сказать, что спальники подбираются по числу участников.

`seedDemoKits()` вызывается в `bin/seed.php` **после** `seedDemoJournal()`:
- комплект с таким slug есть — пропускается; есть чужие комплекты — сущность
  пропускается целиком, как у остальных сидов;
- привязка к статьям — отдельным шагом: `seedDemoJournal()` существующие статьи
  не трогает. `kit_id` ставится только там, где он пуст; нет статьи — предупреждение;
- товар не найден — предупреждение, остальные привязываются.

## Прототипы

Источник — `.docs/product/prototype-map.md`.

- `prototypes/home.html` → `/`, секция `#expert-kits`
  - блоки: `.store-section__head`, `.home-kits`, `.expert-kit-card`
    (`__content`, `__label`, `__title`, `__desc`, `__meta`, `__price`, `__weight`,
    `__visual--photo`), `.btn--circle-arrow`
  - отличия: `?preset=` → `?kit=`; ссылка «Все комплекты» не выводится (страницы
    нет); добавляется число позиций; цена без «от»; карточек три, а не две
- `prototypes/planner.html` → `/planner`: существующий шаблон, новые части — заголовок
  комплекта и пояснение у кнопки
- `prototypes/admin/products.html`, `product-form.html` → `/admin/kits` и форма
- Блок комплекта в статье — **прототипа нет**: собрать из `.badge`, `.chip`, `.btn`
  и приёмов `.article-gear`

**CSS:** `.expert-kit-card` — в `assets/css/blocks/card.css`, `.home-kits` —
в `assets/css/sections/home.css`. Новых файлов нет: дополняются `sections/home.css`
(третья карточка), `sections/journal.css`, `sections/planner.css`.

**JS-модули:** новых нет; правится `gear-planner.js`, используются `modal.js`
и `confirm-submit.js`.

Вёрстку, CSS-классы и структуру разметки брать из прототипов напрямую.
Если прототипа нет — придерживаться дизайн-системы (`prototypes/ui/`).

## Файлы для создания

**Таск 1 — Данные, админка и сид**
- [ ] `database/migrations/2026_12_20_100000_create_kits_and_post_kit.sql` (новый)
- [ ] `config/kits.php` (новый) — `KIT_PRODUCTS_LIMIT`, `HOME_KITS_LIMIT`
- [ ] `config/images.php`, `config/files.php` — пресет и реестр ссылок
- [ ] `app/models/kits.php` (новый) — CRUD, состав в одной транзакции с записью, выборки доступных комплектов
- [ ] `app/validators/KitValidator.php` (новый)
- [ ] `app/controllers/admin/kits/index.php`, `list.php`, `create.php`, `edit.php`, `delete.php` (новые)
- [ ] `app/controllers/admin/index.php` — раздел `kits`
- [ ] `templates/admin/pages/kits/list.tpl`, `form.tpl` (новые)
- [ ] `templates/admin/components/admin-sidebar.tpl` — пункт «Комплекты»
- [ ] `app/models/posts.php`, `app/validators/PostValidator.php` — `kit_id`
- [ ] `app/controllers/admin/blog/create.php`, `edit.php`, `templates/admin/pages/blog/form.tpl` — выбор комплекта
- [ ] `database/seeds/demo-kits.php` (новый), `bin/seed.php`

**Таск 2 — Витрина**
- [ ] `app/services/kits.php` (новый) — карточка комплекта: сумма, вес, число позиций, обложка, миниатюры
- [ ] `app/services/planner.php` — сборка из готового списка товаров, цена и вес первого активного варианта
- [ ] `app/controllers/planner/view.php`, `templates/pages/planner/view.tpl`, `assets/js/modules/gear-planner.js`
- [ ] `app/controllers/home.php`, `templates/pages/home.tpl`
- [ ] `app/controllers/journal/view.php`, `templates/pages/journal/view.tpl`
- [ ] `app/helpers/store-layout.php`, `templates/partials/header.tpl`, `templates/partials/footer.tpl`
- [ ] `assets/css/sections/home.css`, `journal.css`, `planner.css`

**Документация (в том же таске, где появляется логика)**
- [ ] `.docs/product/logic/kits.md` (новый) + строка в таблице «Бизнес-логика» в `CLAUDE.md`
- [ ] `.docs/product/logic/planner.md`, `.docs/product/logic/journal.md`
- [ ] `.docs/app/database-schema.md` + `php bin/dump-schema.php`
- [ ] `.docs/modules/images.md`, `.docs/modules/file-manager.md` — если в них перечислены пресеты и ссылки
- [ ] `.docs/product/prototype-map.md`, `.docs/design/system/design-system.md`
- [ ] `.docs/product/features.md`

## Что НЕ входит в фазу

- Сохранённые проекты, `?trip=`, «Сохранить проект» — Phase 11
- Страница-каталог `/kits` и отдельная страница комплекта
- Добавление в комплект произвольных товаров из планировщика (только замена)
- Количество больше 1 шт. на позицию и расчёт по числу участников
- Выбор варианта товара в планировщике и в составе комплекта
- Остатки на складе: в базе их нет, доступность — только `is_published`
- Скидка на полный комплект, печать и ссылка «Поделиться»

## Важные правила

- Следовать `.docs/app/architecture-rules.md`, `.docs/app/ARCHITECTURE.md` и `.docs/specs/`
- SQL только в models, логика не в шаблонах, вывод строк через `e()`
- Мутации — POST + `csrfField()` / `verifyCsrfToken()`, PRG через `redirectTo()`
- Обложка — только через `storeUploadedImage()`
- Шаблоны админки — только в `templates/admin/`, публичные туда не попадают
- Схема — только миграцией, `schema.sql` — через `php bin/dump-schema.php`
- Не трогать файлы вне раздела «Файлы для создания»

## Definition of Done

- [ ] `php migrate.php` проходит без ошибок; `schema.sql` и `database-schema.md` актуальны
- [ ] `php bin/seed.php` создаёт 3 комплекта с обложками и привязывает их к трём существующим статьям; повторный запуск ничего не дублирует и не меняет выбранный вручную `kit_id`
- [ ] В `/admin/kits` комплект создаётся, редактируется и удаляется; неверные параметры, пустой состав и больше 12 товаров дают ошибку у поля, введённое не теряется
- [ ] Обложка комплекта в `/admin/files` значится используемой; после удаления комплекта статья открывается без блока
- [ ] В форме статьи выбирается и сбрасывается комплект
- [ ] На главной 3 комплекта с верными ценой, весом и числом позиций; черновик не виден; без комплектов нет ни секции, ни ссылок в меню и подвале
- [ ] `/planner?kit=weekend` показывает все 6 позиций и параметры комплекта; замена (и возврат к исходному товару), «Уже есть», вес и бюджет работают; один товар нельзя поставить в две позиции
- [ ] «Пересчитать комплект» переводит к обычному подбору; `/planner` без `kit` работает как раньше
- [ ] Сумма `expedition` одинакова на главной, в статье, планировщике и корзине
- [ ] Неизвестный slug, черновик и комплект без опубликованных товаров — 404; при одном снятом товаре комплект открывается с предупреждением
- [ ] Из статьи комплект открывается в планировщике и добавляется в корзину
- [ ] `/`, статья, `/planner?kit=…`, `/admin/kits` и форма корректны на 375 / 768 / 1280 / 1440 px и в тёмной теме, без ошибок в консоли, прошли `design-slop`
- [ ] В `features.md` отмечены «Готовые экспертные комплекты» (*Phase 10*) и «Туристический журнал…» (*Phase 9, Phase 10*)
