# Phase 3 — Главная страница-витрина

**Дата:** 2026-12-17

---

## Что сделано

- Создана и применена миграция `database/migrations/2026_12_16_000300_home_showcase.sql`: добавлена колонка `categories.image_file_id` (`REFERENCES files(id) ON DELETE SET NULL`, индекс `idx_categories_image`) и флаг `products.is_featured` (`0`/`1`, индекс `idx_products_featured (is_featured, is_published)`); обновлён дамп `database/schema.sql`.
- Добавлены пресет `category_cover` в `config/images.php` (модуль `categories`, версии `thumb` 160×160 и `card` 420×220 в 1x/2x WebP) и строка `categories.image_file_id` в реестр `FILE_REFERENCES` (`config/files.php`, ссылка на `admin/categories/{id}/edit`), чтобы обложки категорий учитывались в `/admin/files` как используемые.
- Расширены модели `app/models/categories.php` (`image_file_id` в `createCategory`/`updateCategory`, выборка `cover_variants` и `getHomeCategories(int $limit = 6)`) и `app/models/products.php` (`is_featured` в `createProduct`/`updateProduct`, выборка `getFeaturedProducts(int $limit = 4)` с запасным вариантом «новые опубликованные»), а также `app/validators/ProductValidator.php` (проверка `is_featured` ∈ `0|1`).
- В админке добавлены загрузка, превью, замена и удаление обложки категории через `storeUploadedImage()` / `deleteStoredImage()` (`app/controllers/admin/categories/{create,edit,delete,list}.php`, `templates/admin/pages/categories/{form,list}.tpl`), а также тумблер «Хит продаж» в форме товара и бейдж `.badge--hit` «Хит» в списке товаров (`app/controllers/admin/products/{create,edit}.php`, `templates/admin/pages/products/{form,list}.tpl`).
- Реализована главная страница-витрина `/` (`app/controllers/home.php`, `templates/pages/home.tpl`) по прототипу `prototypes/home.html`: полноширинный Hero-слайдер (3 статичных слайда, автосмена, точки и клавиши), блок категорий из БД «Всё, что нужно в пути» (до 6 штук с обложками и нейтральной заглушкой при отсутствии фото), 4 статичные карточки сценариев «Куда отправимся?» и блок хитов продаж «Готовы к испытаниям» на компоненте `templates/components/product-card.tpl` с добавлением в корзину (`POST /cart/add`).
- Лента записей референсного блога убрана с `/` и вынесена на `/blog` (`app/controllers/blog/{index,list}.php`, `templates/pages/blog/list.tpl`), чтобы `/blog` и `/blog/{slug}` продолжали работать.
- Добавлен импорт всех 6 обложек категорий (`assets/img/home/cat-*.webp`) в демо-сид (`database/seeds/demo-catalog.php`, `bin/seed.php`) и обновлена документация: `.docs/app/database-schema.md`, `.docs/product/logic/catalog.md`, `.docs/modules/images.md` и `.docs/product/features.md`.

---

## Кратко

Главная страница магазина NORDWAY превратилась из ленты записей референсного блога в полноценную витрину туристического снаряжения. Покупатель сразу видит полноширинный баннер со сменой слайдов, переходит в нужный раздел каталога через карточки категорий с фотографиями или карточки сценариев путешествий и может прямо с главной положить в корзину товары из блока хитов продаж. Администратор управляет обложками категорий (загрузка, замена, удаление и контроль использования в файловом менеджере) и отмечает товары флагом «Хит продаж», который сразу выводит их на главную и подсвечивает бейджем «Хит» в каталоге и админке.

---

## Описание проблемы

До этой фазы по корневому адресу `/` открывалась стартовая лента записей референсного блога вместо витрины интернет-магазина. Покупатель не видел специализацию NORDWAY и не мог с главной перейти в категории или к популярным товарам, в базе данных отсутствовали поля для обложек категорий и отметки хитов продаж, а администратор не имел инструментов для управления оформлением главной страницы.

---

## Схема решения

Реализация выполнена последовательно в два таска с проверкой каждого в реальном браузере (Playwright) на разрешениях 375 / 768 / 1280 / 1440 px и в тёмной теме, а также проверкой вёрстки по правилам `frontend-design` и `design-slop`:

1. **Данные и админка.** Миграцией `2026_12_16_000300_home_showcase.sql` добавлены `categories.image_file_id` и `products.is_featured` с индексами. Для обработки обложек в `config/images.php` заведён пресет `category_cover` (`thumb` 160×160 для списка админки и `card` 420×220 для карточек на главной), а в `config/files.php` — ссылка `FILE_REFERENCES` на `/admin/categories/{id}/edit`. Контроллеры категорий работают по образцу обложки записи блога: валидация `validateImageUpload()` до сохранения, обработка `storeUploadedImage()` только при отсутствии ошибок, удаление старого файла `deleteStoredImage()` строго после успешного `updateCategory()` или `deleteCategory()`. В форме товара добавлен тумблер `.toggle` для `is_featured`, валидируемый в `ProductValidator.php`, а в списке товаров выводится `.badge--hit`.
2. **Главная страница-витрина.** Контроллер `app/controllers/home.php` загружает до 6 категорий через `getHomeCategories(6)` и до 4 хитов через `getFeaturedProducts(4)` (сначала опубликованные с `is_featured = 1` от новых к старым, при их отсутствии — 4 последних опубликованных; черновики исключены всегда) и подготавливает данные карточек (обложки `card`, процент скидки, строку характеристик). Шаблон `templates/pages/home.tpl` собран по разметке `prototypes/home.html` и существующим стилям `assets/css/` (`home.css`, `hero.css`, `card.css`, `badge.css`, `store-shell.css`) и JS-модулю `hero-slider.js` без добавления новых CSS-файлов. Несуществующие на данном этапе блоки (виджет планировщика, комплекты, журнал, рассылка) и кнопки, ведущие на планировщик, не выводятся; все CTA и сценарии ведут на `/catalog`. Пустые секции категорий или товаров скрываются.

**Отклонения от плана и правки по ходу проверки:**
- В `config/images.php` добавлен пресет `category_cover` (не был явно указан в списке файлов фазы), чтобы обложки категорий хранились в `uploads/categories/` и корректно отображались по фильтру модуля `categories` в `/admin/files`.
- При проверке в браузере выявилось, что маршрут `/blog` возвращал 404, поскольку ранее список постов находился на `/`, а `app/controllers/blog/index.php` обрабатывал только `/blog/{slug}`. По образцу `/pages` добавлены `app/controllers/blog/list.php` и `templates/pages/blog/list.tpl`, чтобы `/blog` открывал ленту записей без ошибок.
- В `templates/components/product-card.tpl` добавлена поддержка настраиваемого тега заголовка (`$cardHeadingTag = 'h3'` на главной при `<h2>` по умолчанию на `/catalog` для корректной иерархии `h1 → h2 → h3`) и отображение бейджа `.badge--hit` «Хит» для товаров с `is_featured = 1`.
- По замечанию разработчика после завершения фазы (в блоке категорий на главной отображались фото только у двух категорий, так как для остальных четырёх обложки не были загружены) в `database/seeds/demo-catalog.php` и `bin/seed.php` добавлен идемпотентный импорт всех 6 обложек категорий `assets/img/home/cat-*.webp` через `importLocalImage(..., 'category_cover', 0)` с дозаполнением существующих демо-категорий без обложки.
- Файлы в `assets/css/` не изменялись, поэтому `.docs/design/system/design-system.md` остался без правок; дополнительно обновлена документация `.docs/modules/images.md`.

---

## Затронутые файлы

| Файл | Изменение |
|------|-----------|
| `database/migrations/2026_12_16_000300_home_showcase.sql` | Создан — миграция `categories.image_file_id`, `products.is_featured` и индексов |
| `database/schema.sql` | Изменён — перевыгружен дамп схемы через `php bin/dump-schema.php` |
| `config/files.php` | Изменён — добавлена запись `categories.image_file_id` в `FILE_REFERENCES` |
| `config/images.php` | Изменён — добавлен пресет `category_cover` (`thumb` 160×160, `card` 420×220) |
| `app/models/categories.php` | Изменён — поддержка `image_file_id`, выборка `cover_variants`, добавлена `getHomeCategories()` |
| `app/models/products.php` | Изменён — поддержка `is_featured` в CRUD и выборках, добавлена `getFeaturedProducts()` с запасным вариантом |
| `app/validators/ProductValidator.php` | Изменён — валидация поля `is_featured` (`0`/`1`) |
| `app/controllers/admin/categories/list.php` | Изменён — подготовка миниатюр `thumb` обложек для списка категорий |
| `app/controllers/admin/categories/create.php` | Изменён — валидация и сохранение обложки через `storeUploadedImage()` |
| `app/controllers/admin/categories/edit.php` | Изменён — загрузка, замена и удаление обложки с очисткой старого файла |
| `app/controllers/admin/categories/delete.php` | Изменён — удаление файла обложки через `deleteStoredImage()` при удалении категории |
| `app/controllers/admin/products/create.php` | Изменён — обработка и сохранение поля `is_featured` |
| `app/controllers/admin/products/edit.php` | Изменён — обработка и обновление поля `is_featured` |
| `templates/admin/pages/categories/form.tpl` | Изменён — `enctype="multipart/form-data"` и блок `.image-field` для обложки категории |
| `templates/admin/pages/categories/list.tpl` | Изменён — вывод миниатюры обложки категории в таблице |
| `templates/admin/pages/products/form.tpl` | Изменён — добавлен тумблер «Хит продаж» (`is_featured`) |
| `templates/admin/pages/products/list.tpl` | Изменён — вывод бейджа `.badge--hit` «Хит» для отмеченных товаров |
| `app/controllers/home.php` | Изменён — загрузка категорий и хитов продаж вместо записей блога |
| `templates/pages/home.tpl` | Изменён — главная-витрина по прототипу `prototypes/home.html` |
| `templates/components/product-card.tpl` | Изменён — настраиваемый тег заголовка (`h2`/`h3`) и вывод бейджа `.badge--hit` |
| `app/controllers/blog/index.php` | Изменён — добавлена маршрутизация корневого `/blog` на `list.php` |
| `app/controllers/blog/list.php` | Создан — контроллер списка опубликованных записей блога `/blog` |
| `templates/pages/blog/list.tpl` | Создан — шаблон списка записей блога `/blog` |
| `database/seeds/demo-catalog.php` | Изменён — указаны обложки `cat-*.webp` для всех 6 демо-категорий |
| `bin/seed.php` | Изменён — идемпотентный импорт обложек категорий через `importLocalImage()` |
| `.docs/app/database-schema.md` | Изменён — описаны новые колонки, индексы, пресет и связь `files → categories` |
| `.docs/product/logic/catalog.md` | Изменён — добавлены обложки категорий, флаг «Хит продаж» и сценарий главной-витрины `/` |
| `.docs/modules/images.md` | Изменён — обновлена таблица мест подключения сервиса изображений |
| `.docs/product/features.md` | Изменён — «Главная страница» отмечена частично в Phase 3, CRUD админки дополнен Phase 3 |

---

## Acceptance criteria

- [x] Миграция применяется `php migrate.php` без ошибок, `database/schema.sql` обновлён
- [x] В админке у категории загружается обложка; она видна в форме и в списке; замена и удаление работают
- [x] Обложка категории видна в `/admin/files` как используемая (ссылка ведёт на форму категории)
- [x] В форме товара отмечается «Хит продаж»; в списке товаров у него бейдж «Хит»
- [x] `/` показывает Hero-слайдер с автосменой и переключением точками
- [x] Блок категорий выводит категории из базы с обложками; клик ведёт на `/catalog/{slug}`; категория без обложки выглядит аккуратно
- [x] Блок хитов выводит до 4 отмеченных товаров; если отмеченных нет — новые опубликованные; неопубликованные не попадают
- [x] «В корзину» с главной кладёт товар в корзину, счётчик в шапке растёт
- [x] Карточки сценариев и CTA ведут на существующие страницы, битых ссылок нет
- [x] Записи блога на главной больше не выводятся, `/blog` работает
- [x] Страница корректна на 375 / 768 / 1280 / 1440 px и в тёмной теме, в консоли нет ошибок (проверено Playwright)
- [x] Обновлены `.docs/app/database-schema.md`, `.docs/product/logic/catalog.md`, `.docs/design/system/design-system.md` (CSS не менялся, правка `design-system.md` не потребовалась)
