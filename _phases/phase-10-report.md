# Phase 10 — Готовые комплекты и их связь с журналом

**Дата:** 2026-12-18

---

## Что сделано

- Добавлена миграция `2026_12_20_100000_create_kits_and_post_kit.sql` с таблицами `kits`, `kit_products` и колонкой `posts.kit_id`, обновлены `database/schema.sql` и `.docs/app/database-schema.md`.
- Созданы конфиг `config/kits.php`, пресет обложек `kit_cover` в `config/images.php`, запись `kits.image_file_id` в `FILE_REFERENCES` (`config/files.php`), модель `app/models/kits.php` и валидатор `app/validators/KitValidator.php`.
- Реализован CRUD-раздел админки `/admin/kits` (список, создание, редактирование, удаление с обложкой и составом в одной транзакции), добавлен пункт «Комплекты» в сайдбар и выбор комплекта в форме статьи `/admin/blog`.
- Создан идемпотентный сид `database/seeds/demo-kits.php` (`seedDemoKits()` в `bin/seed.php`): 3 демо-комплекта (`weekend`, `expedition`, `camp-comfort`) с обложками и привязкой к трём статьям журнала без перезаписи ручного выбора.
- Добавлена единая подстановка цены и веса первого активного варианта (`applyFirstActiveVariants()` в `app/services/planner.php`) для обычного подбора, альтернатив и готовых комплектов — суммы совпадают на главной, в статье, планировщике и корзине.
- Реализована витрина: секция `#expert-kits` «Собрано для приключений» на главной (до 3 комплектов), режим планировщика `/planner?kit={slug}` (группировка по категориям, запрет дублей при замене, возврат к исходному товару, предупреждение при снятых с публикации позициях), блок `.article-kit` в статье журнала и условные ссылки «Готовые комплекты» в шапке, мобильном меню и подвале.
- Обновлена проектная документация (`.docs/product/logic/kits.md`, `planner.md`, `journal.md`, `prototype-map.md`, `design-system.md`, `images.md`, `features.md`, `CLAUDE.md`).

---

## Кратко

В магазине появились готовые экспертные комплекты экипировки, связанные с журналом и планировщиком. Администратор собирает наборы снаряжения в `/admin/kits` и привязывает их к статьям, а покупатель находит комплект на главной странице или в конце статьи, открывает его в планировщике с предзаполненными параметрами маршрута, при желании заменяет позиции или отмечает уже имеющиеся и добавляет набор в корзину с точным совпадением цены и веса на всех экранах.

---

## Описание проблемы

До этой фазы планировщик работал только с подбором «с нуля» по правилам `planner_rules`, а у статей журнала не было связи с готовыми наборами снаряжения. Покупатель не мог выбрать готовый проверенный комплект с главной страницы или сразу из статьи маршрута, а при добавлении товаров с вариантами через `/cart/add-kit` цена в планировщике могла расходиться с ценой первого активного варианта в корзине.

---

## Схема решения

Реализация выполнена в два последовательных таска с проверкой каждого в браузере через Playwright:

1. **Данные, админка и сид.** Через миграцию созданы таблицы `kits` и `kit_products`, в `posts` добавлен внешний ключ `kit_id` (`ON DELETE SET NULL`). Модель `app/models/kits.php` инкапсулирует транзакционное сохранение состава и выборки доступных комплектов (`status = 'published'` и минимум один опубликованный товар). Валидатор `KitValidator.php` проверяет параметры маршрута по белым спискам `config/catalog.php` и состав от 1 до `KIT_PRODUCTS_LIMIT` (12) без дублей. Админка `/admin/kits` построена на каркасе `.admin-shell` и `.admin-form-layout`; обложки проходят через `storeUploadedImage()` / `deleteStoredImage()` и видны в `/admin/files`.
2. **Витрина и единый расчёт цены/веса.** В `app/services/planner.php` добавлена общая функция `applyFirstActiveVariants()` (через `getFirstActiveVariantsByProductIds()`), применяемая к обычному подбору, альтернативам, режиму `buildPresetPlannerKit()` и карточкам в `app/services/kits.php`. В `assets/js/modules/gear-planner.js` окно замены исключает не только текущий товар слота, но и все товары, уже стоящие в других позициях комплекта. На главной секция `#expert-kits` использует 3-колоночную сетку `.home-kits--three` (на 640–1024 px — 2+1 с горизонтальной третьей карточкой без «сиротской» ячейки). В статье `/journal/{slug}` блок `.article-kit` выводится между `.article-layout` и «Читайте также» с переходом в планировщик и формой `POST /cart/add-kit`.

**Находки и правки при проверке:**
- При запуске сида системный `php` в окружении оказался без расширения GD — сид выполнен и проверен через PHP 8.3 из OSPanel (`C:\OSPanel-6.5.1\modules\PHP-8.3\php.exe bin/seed.php`), повторный запуск подтвердил идемпотентность.
- На проверке в тёмной теме и аудите `design-slop` обнаружена ссылка на несуществующую переменную `--color-surface-elevated` в `.dark-mode` для `.article-kit__side` в `assets/css/sections/journal.css`; переопределение удалено, блок наследует `--color-surface-muted`.

---

## Затронутые файлы

| Файл | Изменение |
|------|-----------|
| `database/migrations/2026_12_20_100000_create_kits_and_post_kit.sql` | Создан — таблицы `kits`, `kit_products`, колонка `posts.kit_id` и индексы |
| `database/schema.sql` | Изменён — перевыгружен через `php bin/dump-schema.php` |
| `config/kits.php` | Создан — константы `KIT_PRODUCTS_LIMIT` (12) и `HOME_KITS_LIMIT` (3) |
| `config/images.php` | Изменён — добавлен пресет `kit_cover` (`thumb` 160×160, `card` 440×280) |
| `config/files.php` | Изменён — добавлена ссылка `kits.image_file_id` в `FILE_REFERENCES` |
| `app/models/kits.php` | Создан — CRUD комплектов, транзакционное сохранение состава, выборки доступных комплектов |
| `app/validators/KitValidator.php` | Создан — валидация параметров маршрута, бюджета, статуса и состава комплекта |
| `app/controllers/admin/kits/index.php` | Создан — под-роутер `/admin/kits` |
| `app/controllers/admin/kits/list.php` | Создан — список комплектов в админке |
| `app/controllers/admin/kits/create.php` | Создан — создание комплекта с загрузкой обложки |
| `app/controllers/admin/kits/edit.php` | Создан — редактирование комплекта, замена/удаление обложки |
| `app/controllers/admin/kits/delete.php` | Создан — удаление комплекта и его обложки (POST + CSRF + PRG) |
| `app/controllers/admin/index.php` | Изменён — подключён раздел `kits` |
| `templates/admin/pages/kits/list.tpl` | Создан — таблица комплектов на `.admin-shell` |
| `templates/admin/pages/kits/form.tpl` | Создан — форма комплекта на `.admin-form-layout` |
| `templates/admin/components/admin-sidebar.tpl` | Изменён — добавлен пункт «Комплекты» в группе «Магазин» |
| `app/models/posts.php` | Изменён — поддержка `posts.kit_id` и функция `setPostKit()` |
| `app/validators/PostValidator.php` | Изменён — проверка существования `kit_id` |
| `app/controllers/admin/blog/create.php` | Изменён — передача списка комплектов и сохранение `kit_id` |
| `app/controllers/admin/blog/edit.php` | Изменён — передача списка комплектов и сохранение/сброс `kit_id` |
| `templates/admin/pages/blog/form.tpl` | Изменён — добавлено поле выбора «Готовый комплект» с пометкой черновиков |
| `database/seeds/demo-kits.php` | Создан — 3 демо-комплекта с обложками, товарами и привязкой к статьям |
| `bin/seed.php` | Изменён — добавлена функция `seedDemoKits()` после `seedDemoJournal()` |
| `app/services/kits.php` | Создан — расчёт карточки комплекта (цена, вес, число позиций, обложка, миниатюры) |
| `app/services/planner.php` | Изменён — `applyFirstActiveVariants()` и сборка комплекта `buildPresetPlannerKit()` |
| `app/controllers/planner/view.php` | Изменён — обработка `?kit={slug}` с 404 для недоступных комплектов |
| `templates/pages/planner/view.tpl` | Изменён — режим готового комплекта, заголовок, ссылки, предупреждение о недоступных позициях, пояснение у кнопки пересчёта |
| `assets/js/modules/gear-planner.js` | Изменён — исключение товаров, уже стоящих в других позициях комплекта, из окна замены |
| `app/controllers/home.php` | Изменён — загрузка `getHomeKitCards()` |
| `templates/pages/home.tpl` | Изменён — секция `#expert-kits` «Собрано для приключений» |
| `app/controllers/journal/view.php` | Изменён — загрузка `getArticleKitCard()` |
| `templates/pages/journal/view.tpl` | Изменён — блок `.article-kit` «Готовый комплект по этому маршруту» |
| `app/helpers/store-layout.php` | Изменён — добавлена `hasStoreAvailableKits()` |
| `templates/partials/header.tpl` | Изменён — условная ссылка «Готовые комплекты» в меню «Экипировка» и мобильном меню |
| `templates/partials/footer.tpl` | Изменён — условная ссылка «Готовые комплекты» в колонке «Экипировка» |
| `assets/css/sections/home.css` | Изменён — стили `.home-kits--three` и `.expert-kit-card__footer` |
| `assets/css/sections/journal.css` | Изменён — стили блока `.article-kit` с поддержкой тёмной темы |
| `assets/css/sections/planner.css` | Изменён — стили заголовка комплекта и пояснения у кнопки пересчёта |
| `.docs/product/logic/kits.md` | Создан — описание бизнес-логики готовых комплектов |
| `CLAUDE.md` | Изменён — добавлена строка `.docs/product/logic/kits.md` в таблицу «Бизнес-логика» |
| `.docs/product/logic/planner.md` | Изменён — добавлен режим `/planner?kit={slug}` и расчёт по первому активному варианту |
| `.docs/product/logic/journal.md` | Изменён — добавлены поле `kit_id` и блок `.article-kit` в статье |
| `.docs/app/database-schema.md` | Изменён — описаны таблицы `kits`, `kit_products` и колонка `posts.kit_id` |
| `.docs/modules/images.md` | Изменён — добавлено подключение `kit_cover` |
| `.docs/product/prototype-map.md` | Изменён — зафиксированы отличия реализации Phase 10 |
| `.docs/design/system/design-system.md` | Изменён — добавлены новые классы в `home.css`, `planner.css`, `journal.css` |
| `.docs/product/features.md` | Изменён — отмечены «Готовые экспертные комплекты» и «Туристический журнал…» |

---

## Acceptance criteria

- [x] `php migrate.php` проходит без ошибок; `schema.sql` и `database-schema.md` актуальны
- [x] `php bin/seed.php` создаёт 3 комплекта с обложками и привязывает их к трём существующим статьям; повторный запуск ничего не дублирует и не меняет выбранный вручную `kit_id`
- [x] В `/admin/kits` комплект создаётся, редактируется и удаляется; неверные параметры, пустой состав и больше 12 товаров дают ошибку у поля, введённое не теряется
- [x] Обложка комплекта в `/admin/files` значится используемой; после удаления комплекта статья открывается без блока
- [x] В форме статьи выбирается и сбрасывается комплект
- [x] На главной 3 комплекта с верными ценой, весом и числом позиций; черновик не виден; без комплектов нет ни секции, ни ссылок в меню и подвале
- [x] `/planner?kit=weekend` показывает все 6 позиций и параметры комплекта; замена (и возврат к исходному товару), «Уже есть», вес и бюджет работают; один товар нельзя поставить в две позиции
- [x] «Пересчитать комплект» переводит к обычному подбору; `/planner` без `kit` работает как раньше
- [x] Сумма `expedition` одинакова на главной, в статье, планировщике и корзине
- [x] Неизвестный slug, черновик и комплект без опубликованных товаров — 404; при одном снятом товаре комплект открывается с предупреждением
- [x] Из статьи комплект открывается в планировщике и добавляется в корзину
- [x] `/`, статья, `/planner?kit=…`, `/admin/kits` и форма корректны на 375 / 768 / 1280 / 1440 px и в тёмной теме, без ошибок в консоли, прошли `design-slop`
- [x] В `features.md` отмечены «Готовые экспертные комплекты» (*Phase 10*) и «Туристический журнал…» (*Phase 9, Phase 10*)
