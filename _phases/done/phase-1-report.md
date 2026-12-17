# Phase 1 — Каталог и карточка товара

**Дата:** 2026-12-16

---

## Что сделано

- Создана и применена миграция `database/migrations/2026_12_16_000000_catalog.sql` с таблицами `categories`, `products`, `product_images` и индексами; обновлён дамп `database/schema.sql`.
- Реализованы модели (`app/models/categories.php`, `app/models/products.php`) и валидаторы (`CategoryValidator.php`, `ProductValidator.php`) с проверкой уникальности `slug` и `SKU`, формата цен и защитой от удаления категорий с привязанными товарами.
- Вся админ-панель (включая все системные разделы) переведена на каркас прототипа `.admin-shell` с боковым сайдбаром `admin-sidebar.tpl`, топбаром с email, выходом и переключателем темы, а `/admin` открывает список товаров.
- Реализованы CRUD категорий (`/admin/categories`) и CRUD товаров (`/admin/products`) с outdoor-характеристиками, статусом публикации и загрузкой/удалением фотографий галереи через `storeUploadedImage()` (пресет `product_photo`) с учётом в `FILE_REFERENCES`.
- Публичная часть (включая главную `/`) переведена на шапку `.store-header--page`, мобильное меню `.mobile-nav` и подвал `.store-footer--page`.
- Реализованы публичные страницы `/catalog`, `/catalog/{slug}` и `/product/{slug}` с галереей, переключением миниатюр, зумом `#product-zoom-modal`, плитками характеристик, табами «Описание» и «Характеристики» и корректной отдачей 404 для черновиков и неизвестных `slug`.
- Каталог наполнен демо-данными: 6 категорий и 30 товаров с фото и описаниями (12 из HTML-прототипов, 18 по фото в `assets/img/products/`) — сид `database/seeds/demo-catalog.php`, запуск `php bin/seed.php`.
- Обновлена проектная документация: `.docs/app/database-schema.md`, `.docs/product/logic/catalog.md`, `.docs/modules/images.md`, `.docs/design/system/design-system.md`, `.docs/product/features.md`, `CLAUDE.md` и `README.md`.

---

## Кратко

В проекте появился полноценный базовый каталог туристического снаряжения NORDWAY. Администратор в обновлённой админ-панели с боковым меню может создавать и редактировать категории, наполнять их товарами с характеристиками и несколькими фотографиями, управлять публикацией и контролировать используемые файлы в файловом менеджере. Покупатели могут открывать общий каталог и отдельные категории в новом фирменном оформлении сайта, переходить в карточку любого опубликованного товара, листать и увеличивать его фотографии, изучать характеристики и описание. Каталог сразу заполнен: 30 товаров во всех шести категориях, по пять в каждой.

---

## Описание проблемы

До этой фазы проект содержал только базовый шаблон сайта с блогом, статическими страницами, авторизацией админа и HTML-прототипами без бэкенда. У магазина не было ни таблиц каталога, ни управления категориями и товарами в админке, ни публичного каталога и карточки товара, а шапка, подвал и админ-панель оставались в стартовом каркасе шаблона.

---

## Схема решения

Реализация прошла в три последовательных таска с проверкой каждого в браузере через Playwright:

1. **Данные, каркас админки и категории.** Добавлена миграция `2026_12_16_000000_catalog.sql` (`categories`, `products` с `ON DELETE RESTRICT` на категорию, `product_images` с `ON DELETE CASCADE` на товар и `ON DELETE SET NULL` на файл). Созданы процедурные модели на PDO с именованными параметрами и чистые валидаторы без обращений к БД (флаги уникальности и существования категории передаются из контроллеров). В `templates/admin/partials/{header,footer}.tpl` добавлена обёртка `.admin-shell` с сайдбаром `admin-sidebar.tpl` для авторизованного администратора при сохранении текущего экрана входа. Реализован CRUD `/admin/categories`.
2. **Товары и галерея в админке.** В `config/images.php` добавлен пресет `product_photo` (`thumb` 160×160, `card` 400×300, `full` 800×600 в WebP 1x/2x), в `config/files.php` — строка `FILE_REFERENCES` для `product_images.file_id`. Реализованы контроллеры `app/controllers/admin/products/{index,list,create,edit,delete,image-delete}.php` и шаблоны по прототипам `admin/products.html` и `admin/product-form.html` (удаление отдельных фото вынесено в отдельные POST-формы после основной формы через HTML5-атрибут `form="..."` без вложенных `<form>`). Корень `/admin` переключён на список товаров.
3. **Публичный каталог и карточка товара.** В `config/routes.php` подключены разделы `catalog` и `product`. Обновлены публичные `templates/partials/{head,header,footer}.tpl` по прототипам витрины без элементов, не входящих в фазу. Создан компонент `templates/components/product-card.tpl` и страницы `/catalog`, `/catalog/{slug}` и `/product/{slug}`, подключённые к существующим JS-модулям (`store-nav.js`, `theme-toggle.js`, `tabs.js`, `modal.js`, `product-page.js`).

4. **Демо-наполнение каталога (после трёх тасков).** Данные лежат в `database/seeds/demo-catalog.php`: 12 товаров взяты из прототипов (`catalog.html`, `home.html`, `product.html`, `planner.html`, `admin/products.html`) с их ценами, весом, материалами и артикулами, ещё 18 — по фотографиям из `assets/img/products/`, описания сверены с самими снимками. Загрузку делает новый блок `seedDemoCatalog()` в `bin/seed.php` по правилам существующего демо-сида: только ручной запуск из консоли, повторный запуск ничего не дублирует (сверка по `slug` и SKU), при посторонних записях каталог пропускается целиком. Фото проходят тот же конвейер, что загрузка из формы, через новую обёртку `importLocalImage()` в `app/services/images.php` и учитываются в `files`. Для этого нужен PHP с GD: системный CLI PHP 8.4 собран без него, сид запускается PHP 8.3 из OSPanel (`C:\OSPanel-6.5.1\modules\PHP-8.3\php.exe bin/seed.php`), без GD каталог пропускается с сообщением.

**Отклонения от плана:**
- В `app/controllers/admin/blog/index.php` маршрут `/admin/blog` переведён с редиректа на `/admin` на прямой показ `blog/list.php`, чтобы после переключения `/admin` на товары раздел «Записи» оставался доступным из сайдбара.
- В `config/images.php` добавлен пресет `product_photo` (файл не был явно выписан в списке «Файлы для создания», но необходим для `storeUploadedImage()`).
- В `assets/css/sections/catalog.css` (и `.docs/design/system/design-system.md`) добавлены модификатор `.catalog-sidebar--static` для отображения списка категорий на экранах `≤ 1024px` без drawer-панели фильтров и селектор `.catalog-sidebar__cat-btn[aria-current="page"]` для семантической подсветки активной ссылки категории.
- В `config/files.php` для `product_images.file_id` заданы `'title' => 'product_id'` и `'edit' => ''`, поскольку текущая реализация `app/models/files.php` читает колонки напрямую из указанной таблицы без JOIN; файлы корректно учитываются как используемые в `/admin/files` и проходят `/admin/files/check` без расхождений.
- Демо-наполнение каталога в план фазы не входило и добавлено после её выполнения. Сначала оно было сделано PHP-миграцией, но миграции выполняются и при деплое, и демо-товары попали бы на боевой сайт; миграция удалена до публикации (запись о ней убрана из локального `schema_migrations`), наполнение перенесено в ручной сид. Тестовые записи из проверки фазы обработаны: черновик `NW-DRAFT-45` удалён, у `Рюкзак NORDWAY Traverse 65` галерея дополнена до 5 фото в порядке прототипа.
- В `templates/pages/product/view.tpl` для основного фото галереи (`data-gallery-stage-img`) и зум-фото (`data-gallery-zoom-img`) выводится `src` варианта `full` без `srcset`, чтобы `assets/js/modules/product-page.js` корректно переключал изображение при клике по миниатюрам.

---

## Затронутые файлы

| Файл | Изменение |
|------|-----------|
| `database/migrations/2026_12_16_000000_catalog.sql` | Создан — миграция таблиц `categories`, `products`, `product_images` и индексов |
| `database/schema.sql` | Изменён — обновлён дамп схемы через `php bin/dump-schema.php` |
| `app/models/categories.php` | Создан — SQL-модель категорий и генерация уникального slug |
| `app/models/products.php` | Создан — SQL-модель товаров и галереи `product_images` |
| `app/validators/CategoryValidator.php` | Создан — валидация полей категории |
| `app/validators/ProductValidator.php` | Создан — валидация полей товара, цен и характеристик |
| `config/images.php` | Изменён — добавлен пресет `product_photo` (`thumb`, `card`, `full`) |
| `config/files.php` | Изменён — добавлена строка `FILE_REFERENCES` для `product_images.file_id` |
| `config/routes.php` | Изменён — добавлены маршруты `catalog` и `product` |
| `app/controllers/admin/index.php` | Изменён — подключены разделы `categories`, `products` и `/admin` → список товаров |
| `app/controllers/admin/blog/index.php` | Изменён — `/admin/blog` открывает список записей вместо редиректа на `/admin` |
| `app/controllers/admin/categories/index.php` | Создан — под-роутер `/admin/categories` |
| `app/controllers/admin/categories/list.php` | Создан — список категорий с числом товаров |
| `app/controllers/admin/categories/create.php` | Создан — создание категории |
| `app/controllers/admin/categories/edit.php` | Создан — редактирование категории |
| `app/controllers/admin/categories/delete.php` | Создан — удаление категории с блокировкой при наличии товаров |
| `app/controllers/admin/products/index.php` | Создан — под-роутер `/admin/products` |
| `app/controllers/admin/products/list.php` | Создан — список товаров с обложками |
| `app/controllers/admin/products/create.php` | Создан — создание товара и загрузка нескольких фото |
| `app/controllers/admin/products/edit.php` | Создан — редактирование товара и дозагрузка фото |
| `app/controllers/admin/products/delete.php` | Создан — удаление товара вместе с файлами фото |
| `app/controllers/admin/products/image-delete.php` | Создан — удаление отдельной фотографии товара |
| `app/controllers/catalog/index.php` | Создан — под-роутер `/catalog` и `/catalog/{slug}` |
| `app/controllers/catalog/list.php` | Создан — контроллер списка опубликованных товаров и категорий |
| `app/controllers/product/view.php` | Создан — контроллер карточки опубликованного товара `/product/{slug}` |
| `templates/admin/components/admin-sidebar.tpl` | Создан — боковая навигация `.admin-sidebar` |
| `templates/admin/partials/header.tpl` | Изменён — каркас `.admin-shell` и `.admin-topbar` для админа |
| `templates/admin/partials/footer.tpl` | Изменён — закрытие `.admin-workspace` / `.admin-shell` |
| `templates/admin/pages/categories/list.tpl` | Создан — таблица категорий в админке |
| `templates/admin/pages/categories/form.tpl` | Создан — форма создания и редактирования категории |
| `templates/admin/pages/products/list.tpl` | Создан — таблица товаров в админке |
| `templates/admin/pages/products/form.tpl` | Создан — форма товара с характеристиками и галереей фото |
| `templates/partials/head.tpl` | Изменён — обновлён дефолтный заголовок и description на NORDWAY |
| `templates/partials/header.tpl` | Изменён — шапка `.store-header--page` и мобильное меню `.mobile-nav` |
| `templates/partials/footer.tpl` | Изменён — подвал `.store-footer--page` |
| `templates/components/product-card.tpl` | Создан — карточка товара `.product-card` для каталога |
| `templates/pages/catalog/list.tpl` | Создан — шаблон каталога и страницы категории |
| `templates/pages/product/view.tpl` | Создан — шаблон карточки товара с галереей, зумом, характеристиками и табами |
| `assets/css/sections/catalog.css` | Изменён — модификатор `.catalog-sidebar--static` и подсветка `[aria-current="page"]` |
| `app/services/images.php` | Изменён — добавлена `importLocalImage()` для фото с диска проекта (демо-сид) |
| `database/seeds/demo-catalog.php` | Создан — демо-каталог: 6 категорий и 30 товаров с фото |
| `bin/seed.php` | Изменён — блок `seedDemoCatalog()` для категорий, товаров и фото |
| `.docs/app/database-schema.md` | Изменён — документированы `categories`, `products`, `product_images`, связи и демо-сид каталога |
| `.docs/product/logic/catalog.md` | Создан — описание сценариев каталога и управления товарами |
| `.docs/modules/images.md` | Изменён — добавлены точки подключения `product_photo` и `importLocalImage()` |
| `.docs/design/system/design-system.md` | Изменён — отражены правки `catalog.css` |
| `.docs/product/features.md` | Изменён — проставлены пометки о частичной реализации фич в Phase 1 |
| `CLAUDE.md` | Изменён — добавлена строка на `.docs/product/logic/catalog.md` |
| `README.md` | Изменён — шаг демо-наполнения упоминает каталог; чеклист удаления блога уточнён под общий `bin/seed.php` |

---

## Acceptance criteria

- [x] `php migrate.php` применяет миграцию без ошибок, `database/schema.sql` обновлён
- [x] Все разделы админки открываются в каркасе `.admin-shell`; сайдбар подсвечивает текущий раздел, на мобильном выдвигается
- [x] В `/admin/categories` можно создать, отредактировать и удалить категорию; удаление категории с товарами блокируется с сообщением
- [x] В `/admin/products` можно создать товар с характеристиками и несколькими фото, отредактировать его, удалить фото и сам товар
- [x] Загруженные фото товара видны в `/admin/files` как используемые
- [x] Ошибки валидации (пустое название, дубль slug / SKU, неверная цена) показываются в форме, введённые значения сохраняются
- [x] `/catalog` показывает только опубликованные товары с обложкой, ценой и старой ценой; счётчик совпадает с числом карточек
- [x] `/catalog/{slug}` показывает товары категории, активная категория подсвечена; пустая категория — `.catalog-empty`
- [x] `/product/{slug}` показывает галерею с переключением миниатюр и зумом, характеристики, табы; черновик и неизвестный slug — 404
- [x] Страницы корректны на 320 px, 768 px, 1280 px и в тёмной теме (проверено Playwright)
- [x] В консоли браузера нет ошибок
- [x] Документация обновлена: `database-schema.md`, `logic/catalog.md`, `features.md`

Дополнительно, вне Definition of Done:

- [x] `php bin/seed.php` (PHP с GD) заводит 6 категорий и 30 товаров с фото; повторный запуск ничего не дублирует; удалённый демо-товар при следующем запуске заводится заново
- [x] `/catalog` показывает 30 товаров, по 5 в каждой категории, все обложки загружаются, ошибок в консоли нет
- [x] Загрузка фото из формы товара работает как прежде (`storeUploadedImage()` не менялась)
