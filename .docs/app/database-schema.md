# Database Schema

Структура БД проекта: что за таблицы, что значат колонки, как они связаны.
Документ обновляется при **каждом** изменении схемы.

СУБД — SQLite, доступ — только через PDO (`getDB()` из `app/core/db.php`).
Схема создаётся и изменяется **только миграциями** из `database/migrations/`.
Приложение схему не трогает: `getDB()` подключается и проверяет, что все файлы
миграций записаны в таблице `schema_migrations` — если нет, запрос падает
с сообщением «Схема базы устарела».

## Три файла про схему, не перепутать

| Файл | Что это | Кто правит |
|---|---|---|
| `database/migrations/*` | источник схемы: из них база и собирается | разработчик, по файлу на изменение |
| `database/schema.sql` | дамп фактической структуры, чтобы видеть её целиком | никто, выгружается `php bin/dump-schema.php` |
| этот документ | смысл таблиц и колонок, чего в SQL не выразить | разработчик, в том же таске |

---

## Соглашения

- Имя таблицы — множественное число, snake_case: `posts`, `page_comments`
- Первичный ключ — `id INTEGER PRIMARY KEY AUTOINCREMENT`
- Внешний ключ — `{сущность}_id` c `REFERENCES {таблица}(id)`
- Даты — `TEXT NOT NULL DEFAULT (datetime('now'))`, формат `YYYY-MM-DD HH:MM:SS`
- Булевы значения — `INTEGER NOT NULL DEFAULT 0` (0/1)
- Строковые поля — `NOT NULL DEFAULT ''`, а не `NULL`
- Перечисления — `TEXT` + `CHECK (col IN (...))`
- Индексы — на каждый внешний ключ и на колонки, по которым идёт частая сортировка

---

## Как менять схему

Любое изменение — новый файл в `database/migrations/`. Уже применённые файлы
не правятся: на вашей машине они накатились, на сервере накатятся в новой
редакции, и базы разойдутся. Правка применённого файла подсвечивается
раннером как `[ИЗМЕНЕНА]`.

**Имя файла** — `YYYY_MM_DD_HHMMSS_описание.sql` или `.php`, например
`2026_01_15_143000_add_post_cover.sql`. Порядок применения — сортировка
по имени, поэтому дата в начале обязательна. Время отличает два файла,
созданных в один день в разных ветках.

**Новая таблица, новая колонка, индекс** — обычный SQL в `.sql`-файле.
`CREATE TABLE IF NOT EXISTS` больше не нужен: миграция выполняется один раз.

**Изменение данных** (бэкфилл, переименование значений), если его нельзя
выразить одним `UPDATE`, — `.php`-файл, возвращающий функцию:

```php
<?php

return function (PDO $pdo): void {
    // любые запросы через $pdo
};
```

**Операции, которые не работают в транзакции** — `PRAGMA foreign_keys`,
`VACUUM`, перестроение таблицы в SQLite (создать новую → перелить → удалить →
переименовать, потому что `DROP COLUMN` и смена `CHECK` в SQLite недоступны).
Такому файлу нужна первая строка `-- no-transaction`: раннер не откроет
транзакцию, и миграция отвечает за согласованность сама.

**Накатить** — `php migrate.php` (локально) или `/migrate.php?key=КЛЮЧ`
(на сервере, см. `.docs/app/deployment.md`). `php migrate.php --status`
покажет, что будет применено, ничего не выполняя.

После любого изменения — обновить этот файл и перевыгрузить дамп:
`php bin/dump-schema.php`.

---

## Файл базы и демо-контент

Рабочая база `database/database.sqlite` в git **не попадает** — она в `.gitignore`
вместе с `-wal`, `-shm` и копиями `*.bak*`. На сервер переносится руками
(см. `.docs/app/deployment.md`), в репозитории её заменяют два текстовых
источника:

| Что | Где | Когда выполняется |
|---|---|---|
| Схема | `database/migrations/*.sql` | `php migrate.php` или `/migrate.php?key=КЛЮЧ` |
| Первый админ | `database/migrations/2026_09_20_000100_seed_initial_admin.php` | там же, один раз и только если `users` пуста |
| Демо-контент | `database/seeds/demo-posts.php`, `database/seeds/demo-pages.php`, `database/seeds/demo-catalog.php`, `database/seeds/demo-variants.php`, `database/seeds/demo-planner.php`, `database/seeds/demo-kits.php` | только вручную: `php bin/seed.php` |

Демо-сид автоматически не запускается нигде — иначе демо-записи блога
и страниц появились бы на боевом сайте при первом же запросе к нему. Скрипт
работает только из консоли (`PHP_SAPI`), повторный запуск ничего не дублирует
(сверка по `slug`), а при посторонних записях в таблице пропускает эту
сущность целиком и не пишет по ней ничего.

Обложек у записей и страниц в сиде нет намеренно: картинка потянула бы
бинарники в репозиторий, строки в `files` и ссылки в `FILE_REFERENCES`.

Исключение — демо-каталог (`demo-catalog.php`, блок `seedDemoCatalog()`
в `bin/seed.php`): 6 категорий и 30 товаров с фото (12 из прототипов, 18 по фото в `assets/img/products/`). Исходники
фото уже лежат в репозитории как ассеты прототипов (`assets/img/products/`),
сид режет из них версии в `uploads/products/` через `importLocalImage()` —
с записями в `files`, как при загрузке из формы. Поэтому сид каталога требует
PHP с расширением GD; без него каталог пропускается с сообщением.

Новая демо-сущность — новый файл в `database/seeds/` и строка в массиве
`$entities` в `bin/seed.php`.

---

## Таблицы

### `categories` — категории каталога

Разделы каталога туристического снаряжения NORDWAY (Рюкзаки, Палатки, Обувь и т. д.).
Сортировка — `sort_order ASC`, затем `name ASC`.

| Колонка | Тип | Описание |
|---|---|---|
| `id` | INTEGER PK | |
| `name` | TEXT NOT NULL | Название категории |
| `slug` | TEXT NOT NULL UNIQUE | Адрес: `/catalog/{slug}` |
| `description` | TEXT NOT NULL DEFAULT '' | Описание категории |
| `sort_order` | INTEGER NOT NULL DEFAULT 0 | Порядок сортировки в списке |
| `image_file_id` | INTEGER NULL → `files(id)` ON DELETE SET NULL | Обложка категории для главной; NULL — без обложки |
| `created_at` | TEXT NOT NULL | |
| `updated_at` | TEXT NOT NULL | |

Индексы: `idx_categories_image (image_file_id)`

---

### `products` — товары каталога

Позиции каталога с ценой в рублях, outdoor-характеристиками и статусом публикации.

| Колонка | Тип | Описание |
|---|---|---|
| `id` | INTEGER PK | |
| `category_id` | INTEGER NOT NULL → `categories(id)` ON DELETE RESTRICT | Категория товара |
| `name` | TEXT NOT NULL | Название товара |
| `slug` | TEXT NOT NULL UNIQUE | Адрес: `/product/{slug}` |
| `sku` | TEXT NOT NULL UNIQUE | Артикул (SKU) |
| `short_description` | TEXT NOT NULL DEFAULT '' | Краткое описание в блоке покупки |
| `description` | TEXT NOT NULL DEFAULT '' | Подробное описание (вкладка «Описание») |
| `price` | INTEGER NOT NULL | Цена в рублях |
| `old_price` | INTEGER NULL | Старая цена для расчёта скидки |
| `weight_g` | INTEGER NULL | Вес в граммах |
| `volume_l` | INTEGER NULL | Объём в литрах |
| `material` | TEXT NOT NULL DEFAULT '' | Основной материал |
| `waterproof_mm` | INTEGER NULL | Водозащита в мм водного столба |
| `duration_days` | TEXT NOT NULL DEFAULT '' | Рекомендуемая длительность похода (напр. «5–14 дней») |
| `is_published` | INTEGER NOT NULL DEFAULT 0 | `0` — черновик, `1` — опубликован в каталоге |
| `is_featured` | INTEGER NOT NULL DEFAULT 0 | `0` — обычный товар, `1` — отмечен как «Хит продаж» для главной |
| `created_at` | TEXT NOT NULL | |
| `updated_at` | TEXT NOT NULL | |

Индексы: `idx_products_category (category_id)`, `idx_products_published (is_published)`, `idx_products_featured (is_featured, is_published)`

---

### `product_variants` — варианты (модификации) товаров

Конкретные сочетания «объём/размер × цвет» товара со своим артикулом, ценой и характеристиками. Любое из двух измерений может быть пустым (только размеры или только цвета), но не оба одновременно. Если у товара есть активные варианты, `products.price` и `products.old_price` синхронизируются с минимальной ценой активного варианта.

| Колонка | Тип | Описание |
|---|---|---|
| `id` | INTEGER PK | |
| `product_id` | INTEGER NOT NULL → `products(id)` ON DELETE CASCADE | Товар |
| `size_label` | TEXT NOT NULL DEFAULT '' | Объём или размер («65 л», «42», «M») |
| `color_name` | TEXT NOT NULL DEFAULT '' | Название цвета («Тёмно-зелёный») |
| `color_hex` | TEXT NOT NULL DEFAULT '' | Цвет образца в формате `#RRGGBB` или пусто |
| `sku` | TEXT NOT NULL UNIQUE | Уникальный артикул варианта (не пересекается с `products.sku`) |
| `price` | INTEGER NOT NULL | Цена варианта в рублях |
| `old_price` | INTEGER NULL | Старая цена варианта (должна быть выше `price`) |
| `weight_g` | INTEGER NULL | Вес варианта в граммах |
| `volume_l` | INTEGER NULL | Объём варианта в литрах |
| `is_active` | INTEGER NOT NULL DEFAULT 1 | `1` — доступен на витрине, `0` — отключён (`CHECK IN (0, 1)`) |
| `sort_order` | INTEGER NOT NULL DEFAULT 0 | Порядок вывода в карточке товара |
| `created_at` | TEXT NOT NULL | Дата создания (UTC) |
| `updated_at` | TEXT NOT NULL | Дата последнего обновления (UTC) |

Ограничение уникальности: `UNIQUE (product_id, size_label, color_name)`.
Индексы: `idx_product_variants_product_active (product_id, is_active, sort_order)`

---

### `product_images` — галерея фотографий товара

Привязка изображений из `files` к товару. Первое фото по `sort_order`
используется как обложка товара в каталоге и списке админки.

| Колонка | Тип | Описание |
|---|---|---|
| `id` | INTEGER PK | |
| `product_id` | INTEGER NOT NULL → `products(id)` ON DELETE CASCADE | Товар |
| `file_id` | INTEGER NULL → `files(id)` ON DELETE SET NULL | Файл в таблице `files` |
| `sort_order` | INTEGER NOT NULL DEFAULT 0 | Порядок в галерее |

Индексы: `idx_product_images_product (product_id, sort_order)`, `idx_product_images_file (file_id)`

---

### `product_seasons` — сезонность товаров

Привязка товара к сезонам использования. Используется в фильтрах каталога и планировщике экипировки.
Подписи значений хранятся в `PRODUCT_SEASONS` (`config/catalog.php`).

| Колонка | Тип | Описание |
|---|---|---|
| `product_id` | INTEGER PK → `products(id)` ON DELETE CASCADE | Товар |
| `season` | TEXT PK | `spring` \| `summer` \| `autumn` \| `winter` (`CHECK`) |

Составной первичный ключ: `(product_id, season)`.
Индексы: `idx_product_seasons_season (season)`

---

### `product_purposes` — назначение товаров

Привязка товара к типам путешествий. Используется в фильтрах каталога и планировщике экипировки.
Подписи значений хранятся в `PRODUCT_PURPOSES` (`config/catalog.php`).

| Колонка | Тип | Описание |
|---|---|---|
| `product_id` | INTEGER PK → `products(id)` ON DELETE CASCADE | Товар |
| `purpose` | TEXT PK | `trekking` \| `camping` \| `mountain` \| `roadtrip` (`CHECK`) |

Составной первичный ключ: `(product_id, purpose)`.
Индексы: `idx_product_purposes_purpose (purpose)`

---

### `planner_rules` — правила подбора планировщика экипировки

Обязательные категории каталога для каждой пары «тип путешествия × сезон». Настраиваются администратором в `/admin/planner` и используются сервисом подбора `app/services/planner.php`.

| Колонка | Тип | Описание |
|---|---|---|
| `id` | INTEGER PK | |
| `category_id` | INTEGER NOT NULL → `categories(id)` ON DELETE CASCADE | Обязательная категория экипировки |
| `trip_type` | TEXT NOT NULL | `trekking` \| `camping` \| `mountain` \| `roadtrip` (`CHECK`) |
| `season` | TEXT NOT NULL | `spring` \| `summer` \| `autumn` \| `winter` (`CHECK`) |
| `created_at` | TEXT NOT NULL | Дата создания (UTC) |

Ограничение уникальности: `UNIQUE (category_id, trip_type, season)`.
Индексы: `idx_planner_rules_trip_season (trip_type, season)`, `idx_planner_rules_category (category_id)`

---

### `kits` — готовые экспертные комплекты экипировки

Готовые наборы снаряжения, которые выводятся на главной (`#expert-kits`), привязываются к статьям журнала и открываются в планировщике по `/planner?kit={slug}`. Цена и вес комплекта в таблице не хранятся и рассчитываются динамически по опубликованным товарам. Настройки — `config/kits.php` (`KIT_PRODUCTS_LIMIT`, `HOME_KITS_LIMIT`).

| Колонка | Тип | Описание |
|---|---|---|
| `id` | INTEGER PK | |
| `slug` | TEXT NOT NULL UNIQUE | Адрес в планировщике: `/planner?kit={slug}` |
| `title` | TEXT NOT NULL | Название комплекта |
| `description` | TEXT NOT NULL DEFAULT '' | Короткое описание (до 500 символов) |
| `badge` | TEXT NOT NULL DEFAULT '' | Короткая метка («Для новичков», «Экспедиция») |
| `trip_type` | TEXT NOT NULL | `trekking` \| `camping` \| `mountain` \| `roadtrip` (`CHECK`) |
| `season` | TEXT NOT NULL | `spring` \| `summer` \| `autumn` \| `winter` (`CHECK`) |
| `experience` | TEXT NOT NULL DEFAULT 'amateur' | `beginner` \| `amateur` \| `pro` (`CHECK`) |
| `duration` | INTEGER NOT NULL | Длительность похода в днях (2–14) |
| `people` | TEXT NOT NULL | Ключ `PLANNER_PEOPLE` (`1`, `2`, `3-4`, `5+`) |
| `budget` | INTEGER NOT NULL | Ориентир бюджета в рублях (30 000–150 000) |
| `image_file_id` | INTEGER NULL → `files(id)` ON DELETE SET NULL | Обложка (`kit_cover`); NULL — без обложки |
| `status` | TEXT NOT NULL DEFAULT 'draft' | `draft` \| `published` (`CHECK`) |
| `sort_order` | INTEGER NOT NULL DEFAULT 0 | Порядок сортировки (меньше — выше) |
| `created_at` | TEXT NOT NULL | Дата создания (UTC) |
| `updated_at` | TEXT NOT NULL | Дата последнего обновления (UTC) |

Индексы: `idx_kits_status_order (status, sort_order)`, `idx_kits_image (image_file_id)`.
Миграция — `2026_12_20_100000_create_kits_and_post_kit.sql`.

### `kit_products` — состав готового комплекта

| Колонка | Тип | Описание |
|---|---|---|
| `kit_id` | INTEGER NOT NULL → `kits(id)` ON DELETE CASCADE | Комплект |
| `product_id` | INTEGER NOT NULL → `products(id)` ON DELETE CASCADE | Товар из каталога |
| `sort_order` | INTEGER NOT NULL DEFAULT 0 | Порядок позиции в комплекте |

Первичный ключ `(kit_id, product_id)`, индекс `idx_kit_products_product (product_id)`.
От 1 до `KIT_PRODUCTS_LIMIT` (12) товаров на комплект — проверяет `KitValidator.php`. Состав сохраняется в одной транзакции с комплектом (`saveKitProducts()`).

---

### `saved_trips` — сохранённые проекты путешествий

Проекты экипировки, сохранённые покупателями из умного планировщика (`/planner/save`). Сценарий — `.docs/product/logic/saved-trips.md`. Лимиты — `config/trips.php`. Миграция `2026_12_20_101000_create_saved_trips.sql`.

| Колонка | Тип | Описание |
|---|---|---|
| `id` | INTEGER PK | |
| `user_id` | INTEGER NOT NULL → `users(id)` ON DELETE CASCADE | Владелец проекта (покупатель) |
| `kit_id` | INTEGER NULL → `kits(id)` ON DELETE SET NULL | Исходный готовый комплект (если сохранялся на базе `?kit=…`) |
| `title` | TEXT NOT NULL | Название проекта (1–80 символов) |
| `notes` | TEXT NOT NULL DEFAULT '' | Заметка к маршруту (до 500 символов, переносы `\n`) |
| `trip_type` | TEXT NOT NULL | Ключ `PRODUCT_PURPOSES`: `trekking` \| `camping` \| `mountain` \| `roadtrip` (CHECK) |
| `season` | TEXT NOT NULL | Ключ `PRODUCT_SEASONS`: `spring` \| `summer` \| `autumn` \| `winter` (CHECK) |
| `experience` | TEXT NOT NULL DEFAULT 'amateur' | Ключ `PLANNER_EXPERIENCE`: `beginner` \| `amateur` \| `pro` (CHECK) |
| `duration` | INTEGER NOT NULL | Длительность маршрута в днях (`2..14`) |
| `people` | TEXT NOT NULL | Ключ `PLANNER_PEOPLE`: `1` \| `2` \| `3-4` \| `5+` |
| `budget` | INTEGER NOT NULL | Бюджет комплекта в рублях (`30000..150000`) |
| `created_at` | TEXT NOT NULL | Дата создания (UTC) |
| `updated_at` | TEXT NOT NULL | Дата последнего обновления (UTC) |

Индексы: `idx_saved_trips_user_updated (user_id, updated_at)`, `idx_saved_trips_kit (kit_id)`.

### `saved_trip_items` — состав сохранённого проекта

| Колонка | Тип | Описание |
|---|---|---|
| `trip_id` | INTEGER NOT NULL → `saved_trips(id)` ON DELETE CASCADE | Проект путешествия |
| `product_id` | INTEGER NOT NULL → `products(id)` ON DELETE CASCADE | Товар каталога |
| `already_owned` | INTEGER NOT NULL DEFAULT 0 | `0` — нужно докупить, `1` — отмечено «Уже есть» (CHECK `IN (0, 1)`) |
| `sort_order` | INTEGER NOT NULL DEFAULT 0 | Порядок позиции в проекте |

Первичный ключ `(trip_id, product_id)`, индекс `idx_saved_trip_items_product (product_id)`.
От 1 до 30 опубликованных товаров на проект; состав и проект записываются одной транзакцией (`createSavedTrip()` / `updateSavedTrip()`). При удалении проекта позиции удаляются каскадом; при удалении товара из каталога позиция исчезает каскадом.

---

### `user_favorites` — избранное покупателя

Товары, отложенные в аккаунт. Список гостя и администратора живёт в сессии. Сценарий — `.docs/product/logic/favorites.md`. Миграция `2026_12_24_100000_create_user_favorites.sql`.

| Колонка | Тип | Описание |
|---|---|---|
| `user_id` | INTEGER NOT NULL → `users(id)` ON DELETE CASCADE | Покупатель |
| `product_id` | INTEGER NOT NULL → `products(id)` ON DELETE CASCADE | Товар каталога |
| `created_at` | TEXT NOT NULL DEFAULT datetime('now') | Когда добавлен (UTC) |

Первичный ключ `(user_id, product_id)`, индексы `idx_user_favorites_user_created (user_id, created_at)`, `idx_user_favorites_product (product_id)`.
Порядок показа — `created_at DESC, rowid DESC`: у товаров, перенесённых одной пачкой, время совпадает. Не больше 100 строк на покупателя (`FAVORITES_LIMIT`).

---

### `user_compare_items` — список сравнения покупателя

Список гостя и администратора живёт в сессии. Сценарий — `.docs/product/logic/compare.md`. Миграция `2026_12_24_110000_create_user_compare_items.sql`.

| Колонка | Тип | Описание |
|---|---|---|
| `user_id` | INTEGER NOT NULL → `users(id)` ON DELETE CASCADE | Покупатель |
| `product_id` | INTEGER NOT NULL → `products(id)` ON DELETE CASCADE | Товар каталога |
| `sort_order` | INTEGER NOT NULL DEFAULT 0 | Порядок колонок на `/compare` |

Первичный ключ `(user_id, product_id)`, индекс `idx_user_compare_items_product (product_id)`. Не больше 4 строк на покупателя (`COMPARE_LIMIT`).

---

### `product_reviews` — отзывы о товарах

Один отзыв покупателя на товар; на сайте и в рейтинге — только `approved`. Сценарий — `.docs/product/logic/reviews.md`. Миграция `2026_12_24_180000_create_product_reviews.sql`.

| Колонка | Тип | Описание |
|---|---|---|
| `id` | INTEGER PK | |
| `product_id` | INTEGER NOT NULL → `products(id)` ON DELETE CASCADE | Товар |
| `user_id` | INTEGER NOT NULL → `users(id)` ON DELETE CASCADE | Автор |
| `rating` | INTEGER NOT NULL | Оценка, CHECK 1–5 |
| `author_name` | TEXT NOT NULL | Имя для подписи (до 60 символов) |
| `body` | TEXT NOT NULL | Текст (10–2000 символов) |
| `status` | TEXT NOT NULL DEFAULT 'pending' | `pending` \| `approved` \| `rejected` |
| `created_at` | TEXT NOT NULL DEFAULT datetime('now') | Когда написан (UTC) |
| `updated_at` | TEXT NOT NULL DEFAULT datetime('now') | Последняя правка покупателем (UTC); модерация не меняет |

`UNIQUE (product_id, user_id)`, индексы `idx_product_reviews_product_status (product_id, status, created_at)`, `idx_product_reviews_status (status, created_at)`, `idx_product_reviews_user (user_id)`.

---

### `product_related` — сопутствующие товары

Товары, отмеченные вручную для блока «С этим товаром берут». Связь односторонняя. Сценарий — `.docs/product/logic/related-products.md`. Миграция `2026_12_24_200000_create_product_related.sql`.

| Колонка | Тип | Описание |
|---|---|---|
| `product_id` | INTEGER NOT NULL → `products(id)` ON DELETE CASCADE | Товар, на странице которого показан блок |
| `related_product_id` | INTEGER NOT NULL → `products(id)` ON DELETE CASCADE | Сопутствующий товар |
| `sort_order` | INTEGER NOT NULL DEFAULT 0 | Порядок показа |

`PRIMARY KEY (product_id, related_product_id)`, `CHECK (product_id <> related_product_id)`, индекс `idx_product_related_related (related_product_id)`.

---

### `orders` — заказы покупателей

Заказы, оформленные покупателями (как без регистрации, так и из аккаунта) через `/checkout`. Суммы фиксируются в рублях на сервере по актуальным ценам товаров и тарифам доставки из `config/shop.php`.

| Колонка | Тип | Описание |
|---|---|---|
| `id` | INTEGER PK | |
| `number` | TEXT NOT NULL UNIQUE | Человекочитаемый номер заказа формата `NW-{ГГММДД}-{id, 5 цифр}` |
| `user_id` | INTEGER NULL → `users(id)` ON DELETE SET NULL | Аккаунт покупателя (`NULL` для гостевых заказов) |
| `customer_name` | TEXT NOT NULL | Имя покупателя (до 100 символов) |
| `phone` | TEXT NOT NULL | Телефон покупателя |
| `email` | TEXT NOT NULL | Email покупателя |
| `delivery_method` | TEXT NOT NULL | Ключ способа доставки из `config/shop.php` (`pickup`, `courier`) |
| `delivery_address` | TEXT NOT NULL DEFAULT '' | Адрес доставки (заполняется для курьерской доставки) |
| `payment_method` | TEXT NOT NULL | Ключ способа оплаты из `config/shop.php` (`on_delivery`) |
| `comment` | TEXT NOT NULL DEFAULT '' | Комментарий покупателя к заказу |
| `status` | TEXT NOT NULL DEFAULT 'new' | `new` \| `processing` \| `shipped` \| `completed` \| `cancelled` |
| `items_total` | INTEGER NOT NULL | Сумма позиций в рублях |
| `delivery_price` | INTEGER NOT NULL | Стоимость доставки в рублях |
| `total` | INTEGER NOT NULL | Итоговая сумма заказа (`items_total + delivery_price`) |
| `created_at` | TEXT NOT NULL | Дата создания (UTC) |
| `updated_at` | TEXT NOT NULL | Дата последнего обновления (UTC) |

Индексы: `idx_orders_status (status)`, `idx_orders_created_at (created_at)`, `idx_orders_user (user_id)`

---

### `order_items` — позиции заказа

Снимок позиций заказа на момент оформления. При удалении товара из каталога `product_id` сбрасывается в `NULL`, а название, артикул, цена и вес остаются в истории заказа.

| Колонка | Тип | Описание |
|---|---|---|
| `id` | INTEGER PK | |
| `order_id` | INTEGER NOT NULL → `orders(id)` ON DELETE CASCADE | Заказ |
| `product_id` | INTEGER NULL → `products(id)` ON DELETE SET NULL | Товар в каталоге (`NULL`, если товар удалён) |
| `variant_id` | INTEGER NULL → `product_variants(id)` ON DELETE SET NULL | Вариант товара (`NULL`, если товар без вариантов или вариант удалён) |
| `variant_label` | TEXT NOT NULL DEFAULT '' | Подпись варианта на момент заказа («65 л / Графит») |
| `name` | TEXT NOT NULL | Название товара на момент заказа |
| `sku` | TEXT NOT NULL | Артикул товара или варианта на момент заказа |
| `price` | INTEGER NOT NULL | Цена за единицу в рублях на момент заказа |
| `quantity` | INTEGER NOT NULL | Количество (1–10) |
| `weight_g` | INTEGER NULL | Вес единицы товара или варианта в граммах |

Индексы: `idx_order_items_order (order_id)`, `idx_order_items_variant (variant_id)`, `idx_order_items_product (product_id)` — проверка покупки для отзыва

---

### `posts` — статьи журнала NORDWAY

Бывшая референс-сущность шаблона, в Phase 9 стала журналом. Справочники —
`config/journal.php` (`POST_RUBRICS`, `POST_PRODUCTS_LIMIT`, `JOURNAL_LIST_LIMIT`).
Сценарий — `.docs/product/logic/journal.md`.

| Колонка | Тип | Описание |
|---|---|---|
| `id` | INTEGER PK | |
| `title` | TEXT NOT NULL | Заголовок |
| `slug` | TEXT NOT NULL UNIQUE | Адрес: `/journal/{slug}` |
| `excerpt` | TEXT NOT NULL DEFAULT '' | Анонс (до 400 символов) |
| `content` | TEXT NOT NULL DEFAULT '' | Текст с простой разметкой (`## `, `- `, `> `) |
| `status` | TEXT NOT NULL DEFAULT 'draft' | `draft` \| `published` |
| `position` | INTEGER NOT NULL DEFAULT 1 | Порядок в журнале (меньше — выше), 1–999 |
| `cover_file_id` | INTEGER NULL → `files(id)` ON DELETE SET NULL | Обложка; NULL — без обложки |
| `rubric` | TEXT NOT NULL DEFAULT 'tips' | `routes` \| `tips` \| `gear` (CHECK) |
| `trip_type` | TEXT NOT NULL DEFAULT '' | Пусто или ключ `PRODUCT_PURPOSES` — тип похода для кнопки «Собрать комплект» |
| `kit_id` | INTEGER NULL → `kits(id)` ON DELETE SET NULL | Привязанный готовый комплект экипировки; NULL — не выбран |
| `created_at` | TEXT NOT NULL | Дата статьи на витрине |
| `updated_at` | TEXT NOT NULL | |

Индексы: `idx_posts_status (status, position)`, `idx_posts_rubric (status, rubric)`, `idx_posts_kit (kit_id)`.
Миграции полей журнала — `2026_12_19_100000_journal_rubrics_and_products.sql`, `2026_12_20_100000_create_kits_and_post_kit.sql`.

### `post_products` — товары статьи

| Колонка | Тип | Описание |
|---|---|---|
| `post_id` | INTEGER NOT NULL → `posts(id)` ON DELETE CASCADE | Статья |
| `product_id` | INTEGER NOT NULL → `products(id)` ON DELETE CASCADE | Товар |
| `sort_order` | INTEGER NOT NULL DEFAULT 0 | Порядок вывода в колонке «Снаряжение из статьи» |

Первичный ключ `(post_id, product_id)`, индекс `idx_post_products_product (product_id)`.
Не больше `POST_PRODUCTS_LIMIT` (6) товаров на статью — проверяет валидатор.
Набор сохраняется целиком (`savePostProducts()`) в одной транзакции со статьёй.

---

### `pages` — статические страницы

Политика конфиденциальности, обработка персональных данных и подобные
тексты, которые живут отдельно от блога. Набор колонок повторяет `posts`,
отличается адрес: `/pages/{slug}`. Сортировка списка — `position`, затем
заголовок по алфавиту.

| Колонка | Тип | Описание |
|---|---|---|
| `id` | INTEGER PK | |
| `title` | TEXT NOT NULL | Заголовок |
| `slug` | TEXT NOT NULL UNIQUE | Адрес: `/pages/{slug}` |
| `excerpt` | TEXT NOT NULL DEFAULT '' | Краткое описание, оно же `description` страницы |
| `content` | TEXT NOT NULL DEFAULT '' | Текст |
| `status` | TEXT NOT NULL DEFAULT 'draft' | `draft` \| `published` |
| `position` | INTEGER NOT NULL DEFAULT 1 | Порядок сортировки |
| `cover_file_id` | INTEGER NULL → `files(id)` ON DELETE SET NULL | Обложка; NULL — без обложки |
| `created_at` | TEXT NOT NULL | |
| `updated_at` | TEXT NOT NULL | |

Индексы: `idx_pages_status (status, position)`

---

### `files` — загруженные файлы

Общий учёт загрузок всех модулей; его показывает файловый менеджер `/admin/files`
(`.docs/modules/file-manager.md`). Какие колонки сущностей ссылаются на `files.id`,
записано в реестре `FILE_REFERENCES` (`config/files.php`), отдельной таблицы связей нет.
Одна строка — один загруженный исходник со всеми нарезанными версиями.
Пишет сервис `app/services/images.php`, описание — `.docs/modules/images.md`.

| Колонка | Тип | Описание |
|---|---|---|
| `id` | INTEGER PK | |
| `module` | TEXT NOT NULL | Раздел, для которого загружен: `blog`, `pages`, `categories`, `products` |
| `preset` | TEXT NOT NULL DEFAULT '' | Пресет из `config/images.php`: `post_cover`, `page_cover`, `category_cover`, `product_photo` |
| `original_name` | TEXT NOT NULL DEFAULT '' | Имя файла у пользователя |
| `mime_type` | TEXT NOT NULL | Формат загруженного исходника: `image/jpeg` \| `image/png` \| `image/webp`. Версии всегда WebP |
| `stored_bytes` | INTEGER NOT NULL DEFAULT 0 | Суммарный вес всех версий на диске |
| `variants` | TEXT NOT NULL DEFAULT '{}' | JSON: версия → размер и пути файлов по плотностям |
| `uploaded_by` | INTEGER NULL → `users(id)` ON DELETE SET NULL | Кто загрузил |
| `created_at` | TEXT NOT NULL | Дата загрузки (UTC) |

Индексы: `idx_files_module (module, created_at)`

---

### `users` — пользователи (модуль входа)

Остаётся в проекте. Первый админ создаётся миграцией
`2026_09_20_000100_seed_initial_admin.php` из констант `ADMIN_INITIAL_*`
(`config/app.php`) — один раз и только если таблица пуста.

| Колонка | Тип | Описание |
|---|---|---|
| `id` | INTEGER PK | |
| `email` | TEXT NOT NULL UNIQUE | В нижнем регистре |
| `password_hash` | TEXT NOT NULL | `password_hash()`, `PASSWORD_DEFAULT` |
| `role` | TEXT NOT NULL DEFAULT 'admin' | `admin` \| `user` |
| `name` | TEXT NOT NULL DEFAULT '' | Имя пользователя |
| `phone` | TEXT NOT NULL DEFAULT '' | Телефон пользователя |
| `delivery_address` | TEXT NOT NULL DEFAULT '' | Адрес доставки покупателя (до 300 символов); подставляется в `/checkout`. Миграция `2026_12_18_110000_add_delivery_address_to_users.sql` |
| `created_at` | TEXT NOT NULL | |
| `updated_at` | TEXT NOT NULL | |

### `password_resets` — ссылки сброса пароля

| Колонка | Тип | Описание |
|---|---|---|
| `id` | INTEGER PK | |
| `user_id` | INTEGER NOT NULL | → `users.id`, `ON DELETE CASCADE` |
| `token_hash` | TEXT NOT NULL UNIQUE | SHA-256 от токена из письма |
| `expires_at` | TEXT NOT NULL | UTC, `created_at + 60 минут` |
| `used_at` | TEXT NOT NULL DEFAULT '' | Пусто — ссылка не использована |
| `created_at` | TEXT NOT NULL | |

Индексы: `idx_password_resets_user (user_id)`

### `login_attempts` — неудачные попытки входа

| Колонка | Тип | Описание |
|---|---|---|
| `id` | INTEGER PK | |
| `email` | TEXT NOT NULL | Введённый email, в нижнем регистре |
| `ip` | TEXT NOT NULL | `REMOTE_ADDR` |
| `created_at` | TEXT NOT NULL | UTC |

Индексы: `idx_login_attempts_lookup (email, ip, created_at)`.
Записи старше суток удаляются при каждой новой неудачной попытке.

### `settings` — настройки, редактируемые из админки

| Колонка | Тип | Описание |
|---|---|---|
| `key` | TEXT PK | Ключ вида `раздел.имя`, например `mail.smtp_host` |
| `value` | TEXT NOT NULL DEFAULT '' | Значение строкой; типы разбирает сервис раздела |
| `updated_at` | TEXT NOT NULL | UTC, обновляется при каждой записи |

Плоское хранилище «ключ → строка», без схемы на каждое значение.
Смысл ключей знает не модель (`app/models/settings.php`), а сервис
раздела: сейчас это `app/services/mail-settings.php`, ключи `mail.*`
(см. `.docs/integrations/smtp.md`).

Пустой раздел означает «настройки ещё не задавали»: работают умолчания
из `config/`, для почты это выключенный транспорт.

Настройки почты хранятся только здесь — файлов-дублёров у них нет.
Пароль SMTP лежит в открытом виде; защита — закрытый `.htaccess`
доступ к файлу базы. Копия базы (бэкап, выгрузка на локалку) уносит
с собой и пароль, и рабочий почтовый сервер.

---

## Связи

```
categories 1 ── n products        products.category_id      → categories.id  ON DELETE RESTRICT
files      1 ── n categories      categories.image_file_id  → files.id       ON DELETE SET NULL
products   1 ── n product_variants product_variants.product_id → products.id    ON DELETE CASCADE
products   1 ── n product_images   product_images.product_id   → products.id    ON DELETE CASCADE
files      1 ── n product_images   product_images.file_id      → files.id       ON DELETE SET NULL
products   1 ── n product_seasons  product_seasons.product_id  → products.id    ON DELETE CASCADE
products   1 ── n product_purposes product_purposes.product_id → products.id    ON DELETE CASCADE
categories 1 ── n planner_rules    planner_rules.category_id   → categories.id  ON DELETE CASCADE
users      1 ── n orders           orders.user_id              → users.id       ON DELETE SET NULL
orders     1 ── n order_items     order_items.order_id      → orders.id      ON DELETE CASCADE
products   1 ── n order_items     order_items.product_id    → products.id    ON DELETE SET NULL
products   1 ── n product_reviews product_reviews.product_id → products.id   ON DELETE CASCADE
products   1 ── n product_related product_related.product_id, related_product_id → products.id ON DELETE CASCADE
users      1 ── n product_reviews product_reviews.user_id    → users.id      ON DELETE CASCADE
product_variants 1 ── n order_items order_items.variant_id  → product_variants.id ON DELETE SET NULL
files      1 ── n posts           posts.cover_file_id       → files.id       ON DELETE SET NULL
posts      1 ── n post_products   post_products.post_id     → posts.id       ON DELETE CASCADE
products   1 ── n post_products   post_products.product_id  → products.id    ON DELETE CASCADE
files      1 ── n pages           pages.cover_file_id       → files.id       ON DELETE SET NULL
users      1 ── n files           files.uploaded_by         → users.id       ON DELETE SET NULL
users      1 ── n password_resets password_resets.user_id   → users.id       ON DELETE CASCADE
```

`login_attempts` и `settings` ни с чем не связаны: первая пишет email строкой,
а не ссылкой на `users` (попытки входа бывают и под несуществующим адресом),
вторая — плоское хранилище «ключ → строка».

Связь «сущность → файл» внешним ключом не исчерпывается: каждая такая колонка
дополнительно перечисляется в реестре `FILE_REFERENCES` (`config/files.php`),
иначе файловый менеджер сочтёт файл неиспользуемым и разрешит удалить.

---

## Таблица schema_migrations

Служебная таблица раннера миграций. К данным проекта отношения не имеет,
поэтому вынесена из раздела «Таблицы».

| Колонка | Тип | Назначение |
|---|---|---|
| `filename` | `TEXT PRIMARY KEY` | имя применённого файла миграции |
| `checksum` | `TEXT` | sha256 содержимого на момент применения |
| `applied_at` | `TEXT` | когда применена |

На базе, которая уже содержит схему (перенесена с рабочего сервера, отдана
разработчику готовой), файлы отмечаются применёнными без выполнения:
`php migrate.php --baseline`. Делается один раз.
