# Phase 1 — Каталог и карточка товара

## Цель

Покупатель может открыть каталог NORDWAY, выбрать категорию и изучить
карточку товара. Администратор наполняет каталог категориями и товарами
с фотографиями из админки.

## Порядок реализации

- **Таск 1 — Данные, каркас админки, категории:** миграция таблиц
  `categories`, `products`, `product_images`; модели и валидаторы
  категорий и товаров; перевод всей админки на каркас прототипа
  (`.admin-shell`: сайдбар + топбар); CRUD категорий `/admin/categories`.
- **Таск 2 — Товары в админке:** CRUD товаров `/admin/products` с
  характеристиками, ценой, статусом публикации и галереей фото через
  `storeUploadedImage()`; строка в `FILE_REFERENCES`; `/admin` открывает
  список товаров.
- **Таск 3 — Публичный каталог и карточка:** публичный каркас прототипа
  (`.store-header--page`, `.mobile-nav`, `.store-footer--page`), страницы
  `/catalog`, `/catalog/{slug}`, `/product/{slug}`.

## Публичная часть

| Маршрут | Описание |
| ------- | -------- |
| `/catalog` | Все опубликованные товары: шапка каталога со счётчиком, список категорий в сайдбаре, сетка карточек `.product-card` |
| `/catalog/{slug}` | Товары одной категории, хлебные крошки, активная категория в сайдбаре; неизвестный slug — 404 |
| `/product/{slug}` | Карточка товара: галерея, название, артикул, цена и старая цена со скидкой, краткое описание, плитки характеристик, табы «Описание» и «Характеристики»; неопубликованный или неизвестный товар — 404 |

Публичная шапка и подвал меняются на каркас прототипа на всех публичных
страницах (`templates/partials/`). Главная `/` по содержанию остаётся
как есть, но получает новый каркас.

## Админка

| Маршрут | Описание |
| ------- | -------- |
| `/admin` | Список товаров (вместо списка записей блога) |
| `/admin/categories` | Список категорий: название, slug, порядок, число товаров |
| `/admin/categories/create` | Создание категории |
| `/admin/categories/{id}/edit` | Редактирование категории |
| `/admin/categories/{id}/delete` | Удаление (POST + CSRF); категорию с товарами удалить нельзя — сообщение об ошибке |
| `/admin/products` | Список товаров: превью, название, SKU, категория, вес, цена, статус публикации, действия |
| `/admin/products/create` | Создание товара |
| `/admin/products/{id}/edit` | Редактирование товара, загрузка и удаление фото галереи |
| `/admin/products/{id}/delete` | Удаление товара (POST + CSRF) вместе с привязками фото |

Все разделы админки (блог, страницы, файлы, копии, почта, сервер, ошибки,
пароль) переходят на каркас `.admin-shell`: сайдбар с пунктами «Товары»,
«Категории» и системными разделами, топбар с email администратора,
выходом и переключателем темы. Содержимое системных страниц не меняется.

## База данных

| Таблица | Поля |
| ------- | ---- |
| `categories` | id, name, slug (UNIQUE), description, sort_order, created_at, updated_at |
| `products` | id, category_id (FK → categories, RESTRICT), name, slug (UNIQUE), sku (UNIQUE), short_description, description, price (INTEGER, рубли), old_price (INTEGER NULL), weight_g (INTEGER NULL), volume_l (INTEGER NULL), material, waterproof_mm (INTEGER NULL), duration_days (TEXT, напр. «5–14 дней»), is_published (0/1), created_at, updated_at |
| `product_images` | id, product_id (FK → products, CASCADE), file_id (FK → files), sort_order |

Индексы: `products(category_id)`, `products(is_published)`,
`product_images(product_id, sort_order)`.

Первое фото по `sort_order` — обложка товара в списках.
`product_images.file_id` — новая строка в `FILE_REFERENCES` (`config/files.php`).

## Прототипы

Источник — `.docs/product/prototype-map.md`.

**Страницы:**

- `prototypes/catalog.html` → `/catalog`, `/catalog/{slug}` — подбор снаряжения
  - блоки: `.store-header--page`, `.mobile-nav`, `.page-breadcrumbs`, `.catalog-hero` (`[data-catalog-count]`), `.catalog-layout`, `.catalog-sidebar` (только список категорий `.catalog-sidebar__cat-btn`), `.catalog-grid`, `.product-card`, `.catalog-empty`, `.store-footer--page`
  - переходы: → `/product/{slug}` (есть); → главная `/` (есть); → планировщик, журнал, `#expert-kits` — **нет в фазе**, пункты навигации не выводятся или ведут на `/catalog`
  - не переносим: фильтры цены/веса/сезона/назначения, тумблер наличия, `.catalog-toolbar` с сортировкой, `.catalog-chips`, `.catalog-pager`, `.catalog-planner-cta`, кнопки «В корзину», избранное, сравнение
- `prototypes/product.html` → `/product/{slug}` — детальная карточка товара
  - блоки: `.page-breadcrumbs`, `.product-hero`, `.product-gallery.product-gallery--photo` (`[data-gallery-thumb]`, зум `#product-zoom-modal`), `.product-buy-box.product-buy-box--page` (заголовок, `[data-product-sku]`, цена, бейдж скидки, краткое описание), `.spec-tiles`, `.tabs.tabs--underline[data-tabs]` с вкладками «Описание» (`.product-details-grid`) и «Характеристики» (`.product-specs-dl`)
  - переходы: → `/catalog/{slug категории}` из хлебных крошек (есть); → планировщик — **нет в фазе**, ссылки не выводятся
  - не переносим: `.size-badges`, `.swatch-thumbs`, `.counter-input`, «В корзину», «Купить в 1 клик» (`#one-click-modal`), статус наличия, `.series-banner`, `.reviews-summary`, вкладки «Доставка и возврат» и «Отзывы», блок «С этим товаром берут», `.newsletter-strip`
- `prototypes/admin/products.html` → `/admin/products` — список товаров
  - блоки: `.admin-shell`, `.admin-sidebar`, `.admin-topbar`, `.admin-page-head`, `.admin-panel`, `.table.admin-products-table`, `.admin-product-cell`, `.badge`
  - переходы: → `/admin/products/create`, `/admin/products/{id}/edit` (есть); → дашборд, заказы — **нет в фазе**
  - не переносим: `.admin-toolbar` (поиск и фильтры), массовый выбор, колонку остатка, пагинацию
- `prototypes/admin/product-form.html` → `/admin/products/create`, `/admin/products/{id}/edit` — форма товара
  - блоки: `.admin-form`, `.admin-page-head`, `.admin-form-layout`, `.admin-panel`, `.admin-field-grid--three`, `.admin-field-grid`, `.admin-gallery-grid`, `.admin-gallery-thumb`, `.file-dropzone`
  - переходы: → `/admin/products` («Отмена»); → `/product/{slug}` («Предпросмотр», только для опубликованного)
  - не переносим: «Модификации и остатки» (`.admin-variant-list`), тумблер «Готовы к испытаниям», «Правила умного планировщика»
- Категории в админке — прототипа нет: список и форма собираются из тех же блоков `.admin-page-head`, `.admin-panel`, `.table`, `.admin-form-layout`.
- `prototypes/admin/login.html` — **не в фазе**: экран входа остаётся текущим.

**Компоненты** (все файлы уже есть в `assets/css/blocks/` и `assets/css/sections/`,
новые не создаются): `button.css`, `input.css`, `card.css` (`.product-card`),
`badge.css`, `nav.css` (`.breadcrumbs`, `.tabs`, `.brand-logo`), `store-shell.css`,
`admin-shell.css`, `app-components.css` (`.product-gallery`, `.product-buy-box`,
`.spec-tiles`), `table.css`, `modal.css`, `alert.css`, `file-input.css`;
секции `sections/catalog.css`, `sections/product.css`.

**JS-модули** (есть в `assets/js/modules/`): `store-nav.js`, `theme-toggle.js`,
`tabs.js`, `modal.js`, `product-page.js` (только галерея и зум — переключение
объёма/цвета и «Купить в 1 клик» молча выходят без своих элементов),
`admin-ui.js` (мобильный сайдбар), `confirm-submit.js` (подтверждение удаления),
`notify.js`. `catalog-filters.js` и `store-actions.js` в фазе не задействуются.

`assets/` уже содержит стили и скрипты прототипов — повторное копирование
из `prototypes/` не нужно.

Вёрстку, CSS-классы и структуру разметки брать из прототипов напрямую.
Не придумывать разметку и стили. Если прототипа нет — придерживаться
дизайн-системы (`prototypes/ui/` — `ui.html`, `general.html`,
`app-components.html`).

## Файлы для создания

**Таск 1**
- [ ] `database/migrations/2026_12_16_000000_catalog.sql` — таблицы `categories`, `products`, `product_images`
- [ ] `app/models/categories.php`
- [ ] `app/models/products.php` (включая функции галереи `product_images`)
- [ ] `app/validators/CategoryValidator.php`
- [ ] `app/validators/ProductValidator.php`
- [ ] `templates/admin/partials/head.tpl`, `header.tpl`, `footer.tpl` — каркас `.admin-shell`
- [ ] `templates/admin/components/admin-sidebar.tpl`
- [ ] `app/controllers/admin/index.php` — разделы `categories`, `products`, `/admin` → список товаров
- [ ] `app/controllers/admin/categories/index.php`, `list.php`, `create.php`, `edit.php`, `delete.php`
- [ ] `templates/admin/pages/categories/list.tpl`, `form.tpl`

**Таск 2**
- [ ] `app/controllers/admin/products/index.php`, `list.php`, `create.php`, `edit.php`, `delete.php`, `image-delete.php`
- [ ] `templates/admin/pages/products/list.tpl`, `form.tpl`
- [ ] `config/files.php` — строка `FILE_REFERENCES` для `product_images.file_id`

**Таск 3**
- [ ] `templates/partials/head.tpl`, `header.tpl`, `footer.tpl` — каркас `.store-header--page` / `.store-footer--page`
- [ ] `templates/components/product-card.tpl`
- [ ] `app/controllers/catalog/index.php`, `list.php`
- [ ] `app/controllers/product/view.php`
- [ ] `templates/pages/catalog/list.tpl`
- [ ] `templates/pages/product/view.tpl`
- [ ] `config/routes.php` — маршруты `catalog`, `product`

**Документация**
- [ ] `.docs/app/database-schema.md` + `php bin/dump-schema.php`
- [ ] `.docs/product/logic/catalog.md` — сценарий каталога и управления товарами + строка в таблице `CLAUDE.md`
- [ ] `.docs/product/features.md` — отметить реализованное в Phase 1

## Что НЕ входит в фазу

- Главная-витрина по прототипу `home.html` (Hero, категории, бестселлеры, комплекты, журнал)
- Варианты товара (цвет / объём / размер), остатки на складе, статус наличия
- Корзина, оформление заказа, «Купить в 1 клик», заказы в админке, дашборд
- Фильтры, сортировка, пагинация каталога, поиск
- Сезонность и назначение товара, правила и комплекты планировщика, сам планировщик
- Отзывы и рейтинги, избранное, сравнение, рекомендации сопутствующих товаров
- Журнал, подписка на рассылку
- Новый экран входа по `admin/login.html`
- Удаление референс-модуля `blog`

## Важные правила

- Следовать `.docs/app/architecture-rules.md` и `.docs/app/ARCHITECTURE.md`
- Следовать `.docs/specs/` для PHP, JS, CSS, HTML
- Новые разделы делаются по образцу референс-модуля `blog`
- Схема БД — только миграцией, после — `php migrate.php`
- SQL только в models, логика не в шаблонах
- Загрузка фото — только `storeUploadedImage()`, вывод — через `asset()` / компонент `responsive-image.tpl`
- Цены — через `formatPrice()`, строки — через `e()`
- Шаблоны админки — только в `templates/admin/{pages,components,partials}/`,
  публичные — в `templates/{pages,components,partials}/`. Не смешивать.
- Не трогать файлы вне раздела «Файлы для создания»
- Вёрстку — через `frontend-design`, в конце — `design-slop`; изменения в `assets/css/` отразить в `.docs/design/system/design-system.md`

## Definition of Done

- [ ] `php migrate.php` применяет миграцию без ошибок, `database/schema.sql` обновлён
- [ ] Все разделы админки открываются в каркасе `.admin-shell`; сайдбар подсвечивает текущий раздел, на мобильном выдвигается
- [ ] В `/admin/categories` можно создать, отредактировать и удалить категорию; удаление категории с товарами блокируется с сообщением
- [ ] В `/admin/products` можно создать товар с характеристиками и несколькими фото, отредактировать его, удалить фото и сам товар
- [ ] Загруженные фото товара видны в `/admin/files` как используемые
- [ ] Ошибки валидации (пустое название, дубль slug / SKU, неверная цена) показываются в форме, введённые значения сохраняются
- [ ] `/catalog` показывает только опубликованные товары с обложкой, ценой и старой ценой; счётчик совпадает с числом карточек
- [ ] `/catalog/{slug}` показывает товары категории, активная категория подсвечена; пустая категория — `.catalog-empty`
- [ ] `/product/{slug}` показывает галерею с переключением миниатюр и зумом, характеристики, табы; черновик и неизвестный slug — 404
- [ ] Страницы корректны на 320 px, 768 px, 1280 px и в тёмной теме (проверено Playwright)
- [ ] В консоли браузера нет ошибок
- [ ] Документация обновлена: `database-schema.md`, `logic/catalog.md`, `features.md`
