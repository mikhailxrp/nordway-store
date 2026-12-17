# Phase 6 — Варианты товара и закрытие базового функционала

**Дата:** 2026-12-17

---

## Что сделано

- Созданы и применены две миграции: `database/migrations/2026_12_17_190000_create_product_variants.sql` (таблица `product_variants` с `ON DELETE CASCADE` на `products.id`, `UNIQUE (product_id, size_label, color_name)`, уникальным `sku`, `CHECK (is_active IN (0, 1))` и индексом `idx_product_variants_product_active`) и `database/migrations/2026_12_17_191000_add_variant_to_order_items.sql` (колонки `variant_id` с `ON DELETE SET NULL`, `variant_label` и индекс `idx_order_items_variant`); перевыгружен дамп `database/schema.sql`.
- Реализованы модель `app/models/product-variants.php` (`getProductVariants()`, `getActiveProductVariants()`, `getProductVariantById()`, `isVariantSkuTaken()`, `saveProductVariants()`, `syncProductPriceFromVariants()`, `countProductVariants()`, `hasActiveProductVariants()`, `getActiveProductVariantsByIds()`, `getFirstActiveVariantsByProductIds()`, `formatVariantLabel()`) и валидатор `app/validators/ProductVariantValidator.php`; `createProduct()` и `updateProduct()` в `app/models/products.php` сохраняют товар, признаки и варианты в одной транзакции и синхронизируют `products.price` / `old_price` с минимальной ценой активного варианта; `isProductSkuTaken()` учитывает артикулы вариантов.
- В форме товара админки (`/admin/products/create`, `/admin/products/{id}/edit`) добавлен блок «Варианты товара» по прототипу (`templates/admin/pages/products/form.tpl`, `assets/css/blocks/admin-shell.css`, `assets/js/modules/admin-ui.js`) с добавлением/удалением строк, показом ошибок у строки без потери введённых данных и подсказкой расчёта цены; в `/admin/products` выводится число вариантов; в `database/seeds/demo-variants.php` и `bin/seed.php` добавлен идемпотентный демо-сид (15 вариантов для 4 товаров).
- В карточке товара (`/product/{slug}`) реализованы селекторы объёма/размера (`.size-badges`) и цвета (`.swatch-thumbs`, `.swatch-thumbs__preview--custom` через `--swatch-color` с автоконтрастом `.swatch-thumbs__preview--light`) с живым пересчётом цены, скидки, артикула, веса, объёма и скрытого `variant_id` по JSON (`<script type="application/json" data-product-variants>`, `assets/js/modules/product-page.js`) и блокировкой недоступных сочетаний (`aria-disabled="true"`).
- Корзина (`app/services/cart.php`, `app/controllers/cart/{add,update,remove,add-kit}.php`) переведена на композитный ключ `"productId:variantId"` с проверкой принадлежности и активности варианта, молчаливой очисткой отключённых вариантов и подстановкой первого активного варианта при добавлении комплекта из `/planner`; заказы (`app/models/orders.php`, `app/controllers/checkout/form.php`) сохраняют `variant_id`, `variant_label`, артикул, цену и вес варианта и показывают подпись варианта в `/cart`, `/checkout` и `/admin/orders/{id}`; в каталоге и на главной (`templates/components/product-card.tpl`) для товаров с вариантами отображается «от N ₽» и ссылка «Выбрать».
- На главную `/` (`app/controllers/home.php`, `templates/pages/home.tpl`) добавлены виджет планировщика `.planner-widget.planner-widget--photo` (GET → `/planner` с `trip_type`, `season`, `duration`, `budget`) и ссылки 4 карточек `.activity-card` на `/planner?trip_type=…`; в каталог (`/catalog`, `/catalog/{slug}`) добавлен фильтр-слайдер «Объём до» (`volume_max`) с чипами, сбросом, пагинацией и прогрессивным обновлением в `assets/js/modules/catalog-filters.js`.
- По замечанию разработчика после проверки фазы устранены резкие и дёрганые переходы между страницами: включены нативные CSS View Transitions с фиксацией шапки и каркаса админки, `scrollbar-gutter: stable`, предзагрузка шрифтов, перенос `theme-init.tpl` до CSS, сохранение скрытой полосы доставки в `sessionStorage` и короткое кэширование CSS/JS в `.htaccess`.
- Обновлена вся сопутствующая документация (`.docs/app/database-schema.md`, `.docs/product/logic/{catalog,cart-checkout,planner}.md`, `.docs/product/prototype-map.md`, `.docs/design/system/design-system.md`), а в `.docs/product/features.md` закрыт весь раздел «Базовый функционал».

---

## Кратко

В магазине NORDWAY заработали модификации товаров по объёму/размеру и цвету — от заведения в админке до оформления заказа. Покупатель видит на карточках в каталоге и на главной цену «от N ₽» и кнопку «Выбрать», в карточке товара переключает объём/размер и цвет с мгновенным пересчётом цены, скидки, артикула и веса, при этом несуществующие сочетания недоступны для выбора. В корзину можно положить один и тот же товар в разных вариантах как отдельные строки с независимым количеством и удалением, а при оформлении заказа вариант фиксируется в истории заказа и виден в админке; комплект из планировщика автоматически подставляет первый активный вариант. Кроме того, в каталоге заработал фильтр по объёму, а на главной появились виджет быстрого старта планировщика и переходы с карточек сценариев — тем самым полностью закрыт базовый функционал магазина. Дополнительно сглажены переходы между страницами, чтобы навигация по сайту работала плавно и без рывков.

---

## Описание проблемы

До этой фазы товары каталога поддерживали только один набор цены, артикула и веса без выбора объёма, размера или цвета: администратор не мог заводить модификации в форме товара, в карточке товара отсутствовали селекторы, корзина хранила позиции только по `product_id`, а заказы не сохраняли выбранный вариант. Кроме того, оставались незакрытыми последние два пункта базового функционала — в каталоге не было фильтра по объёму, а на главной странице отсутствовал виджет планировщика и ссылки карточек сценариев вели в `/catalog` вместо `/planner`.

---

## Схема решения

Реализация выполнена последовательно в три таска с проверкой каждого в Playwright (375 / 768 / 1280 / 1440 px, светлая и тёмная темы, 0 JS-ошибок в консоли) и проходом по `frontend-design` и `design-slop`:

1. **Варианты товара: данные и админка (Таск 1).** Миграция `2026_12_17_190000_create_product_variants.sql` создала таблицу `product_variants`. Вся работа с БД вынесена в `app/models/product-variants.php`, разбор массивов POST и валидация — в `app/validators/ProductVariantValidator.php` (без запросов к БД). Сохранение товара и его вариантов обёрнуто в общую транзакцию внутри `createProduct()` / `updateProduct()` с пересчётом `products.price` / `old_price` по минимальной цене активного варианта. Чтобы при редактировании обмен артикулами или сочетаниями `(size_label, color_name)` между существующими строками не вызывал конфликта `UNIQUE` в SQLite и сохранял `id` вариантов, `saveProductVariants()` предварительно освобождает уникальные ключи обновляемых строк внутри транзакции. В `form.tpl` блок вариантов скомпонован в `.admin-variant-row` с сетками `.admin-field-grid--three`; `admin-ui.js` поддерживает удаление любой строки вплоть до последней и генерацию уникальных `id`/`for` при клонировании `<template>`.
2. **Варианты на витрине, в корзине и заказе (Таск 2).** Миграция `2026_12_17_191000_add_variant_to_order_items.sql` расширила `order_items`. В `app/models/products.php` в публичные выборки добавлен флаг `has_variants`, по которому `product-card.tpl` выводит «от N ₽» и ссылку «Выбрать». Карточка `/product/{slug}` передаёт активные варианты через `json_encode` с флагами `JSON_HEX_*` в `<script type="application/json" data-product-variants>`, а `product-page.js` подбирает вариант по паре `(размер, цвет)`, обновляет UI и `variant_id`, блокируя недоступные сочетания (`aria-disabled="true"`). Корзина (`app/services/cart.php`) переведена на ключ `"productId:variantId"` с проверками в `add.php` / `update.php` / `remove.php`, очисткой отключённых вариантов в `getCartDetails()` и выбором первого активного варианта в `add-kit.php`. `createOrder()` читает цены, артикулы, вес и подпись варианта строго из БД.
3. **Входы в планировщик и фильтр по объёму (Таск 3).** В `app/controllers/home.php` и `templates/pages/home.tpl` перенесён виджет `.planner-widget.planner-widget--photo` из прототипа с именами параметров `/planner` (`trip_type`, `season`, `duration`, `budget`) и справочниками `config/catalog.php`, а 4 карточки `.activity-card` направлены на `/planner?trip_type=…`. Фильтр `volume_max` добавлен в `buildPublishedProductsFilter()`, `getPublishedPriceWeightBounds()`, `app/helpers/catalog.php`, `app/controllers/catalog/list.php`, `templates/pages/catalog/list.tpl` и `assets/js/modules/catalog-filters.js`.

**Отклонения от плана и правки по ходу проверки:**
- **Подключение модели в `bin/seed.php`.** При первом прогоне сида возникла ошибка повторного объявления `getProductVariants()`, так как `products.php` уже подключал `product-variants.php`. Заменено на `require_once` в `bin/seed.php`; повторный прогон подтвердил идемпотентность (15 вариантов добавлены один раз и пропущены на втором запуске).
- **Поле активности варианта в форме админки.** Вместо чекбоксов для `variant_active[]` (которые при снятии не отправляются браузером и сдвигают индексы массивов) использован `<select name="variant_active[]">` («Активен» / «Отключён»), что гарантирует строгое соответствие индексов строк с JS и без JS.
- **Правки по `design-slop`.** Для светлых пользовательских HEX-цветов (например, Охра `#C98A2E`) добавлен серверный расчёт относительной яркости WCAG (`L > 0.179`) и класс `.swatch-thumbs__preview--light` (тёмный текст `#1C221C`, контраст `6.3:1`), а на `.size-badges__item` добавлен `min-height: 44px` под `@media (pointer: coarse)`.
- **Прогрессивное обновление `volume_max` в `catalog-filters.js`.** В плане предполагалось не менять `catalog-filters.js`, но для работы слайдера объёма в AJAX-режиме (сборка `volume_max` в URL и скрытие/показ группы при смене категории, например на «Палатки») в модуль добавлены `[data-filter-volume]` и `syncSliderGroup` для `[data-catalog-volume-group]`. Слайдер объёма не выводится в категориях без диапазона объёмов (`max <= min`).
- **Сглаживание переходов между страницами (по запросу разработчика в сессии).** Профилирование в Playwright выявило 86 синхронных 304-ревалидаций CSS/JS на каждый клик из-за `Cache-Control: no-cache` в `.htaccess`, отсутствие анимации смены документа и сдвиг ширины скроллбара. Внесены правки в `.htaccess` (`public, max-age=60, stale-while-revalidate=300`, время `load` снизилось до ~160 мс при 0 сетевых 304), `assets/css/base/base.css` (`@view-transition { navigation: auto; }`, `180ms`, `scrollbar-gutter: stable`), `store-shell.css` и `admin-shell.css` (`view-transition-name` для шапки и каркаса админки), `templates/partials/head.tpl`, `templates/admin/partials/head.tpl` (`theme-init.tpl` до CSS, `<link rel="preload">` для `Inter`/`Manrope`), `templates/components/theme-init.tpl` и `assets/js/modules/store-nav.js` (сохранение скрытия полосы доставки в `sessionStorage`).

---

## Затронутые файлы

| Файл | Изменение |
|------|-----------|
| `database/migrations/2026_12_17_190000_create_product_variants.sql` | Создан — миграция таблицы `product_variants` с `UNIQUE` и индексом |
| `database/migrations/2026_12_17_191000_add_variant_to_order_items.sql` | Создан — добавление `variant_id`, `variant_label` и индекса в `order_items` |
| `database/schema.sql` | Изменён — перевыгружен дамп схемы через `php bin/dump-schema.php` |
| `database/seeds/demo-variants.php` | Создан — 15 демо-вариантов для 4 товаров (рюкзак, ботинки, куртка, спальник) |
| `bin/seed.php` | Изменён — добавлен идемпотентный блок `seedDemoVariants()` |
| `app/models/product-variants.php` | Создан — CRUD и выборки вариантов, `isVariantSkuTaken()`, `saveProductVariants()`, `syncProductPriceFromVariants()`, `formatVariantLabel()` |
| `app/models/products.php` | Изменён — транзакционное сохранение вариантов, `isProductSkuTaken()` с учётом вариантов, `variants_count`, `has_variants`, фильтр и границы `volume_max` |
| `app/models/orders.php` | Изменён — сохранение и чтение `variant_id`, `variant_label`, цены, артикула и веса варианта в `createOrder()` / `getOrderItems()` |
| `app/validators/ProductVariantValidator.php` | Создан — разбор POST-строк вариантов и их валидация |
| `app/services/cart.php` | Изменён — композитный ключ `"productId:variantId"`, загрузка вариантов из БД, очистка отключённых вариантов |
| `app/helpers/catalog.php` | Изменён — границы, разбор, query-строка и чипы фильтра `volume_max` |
| `app/controllers/admin/products/create.php` | Изменён — валидация и сохранение вариантов при создании товара |
| `app/controllers/admin/products/edit.php` | Изменён — загрузка, валидация и обновление вариантов в форме товара |
| `app/controllers/cart/add.php` | Изменён — проверка обязательности, принадлежности и активности `variant_id` |
| `app/controllers/cart/update.php` | Изменён — обновление количества по паре `(product_id, variant_id)` с проверкой варианта |
| `app/controllers/cart/remove.php` | Изменён — удаление строки корзины по паре `(product_id, variant_id)` |
| `app/controllers/cart/add-kit.php` | Изменён — подстановка первого активного варианта для товаров с вариантами |
| `app/controllers/checkout/form.php` | Изменён — передача ключей `"productId:variantId"` в `createOrder()` |
| `app/controllers/product/view.php` | Изменён — подготовка уникальных размеров/цветов, автоконтраста свотчей, JSON вариантов и стартовых характеристик |
| `app/controllers/catalog/list.php` | Изменён — передача `volume_max` в `$queryFilters` |
| `app/controllers/home.php` | Изменён — передача справочников и значений по умолчанию для виджета планировщика |
| `templates/admin/pages/products/form.tpl` | Изменён — блок «Варианты товара», `<template id="variant-row-template">`, ошибки у строк и подсказка цены |
| `templates/admin/pages/products/list.tpl` | Изменён — бейдж числа вариантов в строке товара |
| `templates/admin/pages/orders/view.tpl` | Изменён — вывод `variant_label` под названием позиции |
| `templates/pages/product/view.tpl` | Изменён — селекторы `.size-badges` / `.swatch-thumbs`, JSON вариантов и скрытый `variant_id` |
| `templates/pages/cart/view.tpl` | Изменён — подпись варианта и `variant_id` в формах количества и удаления |
| `templates/pages/checkout/form.tpl` | Изменён — подпись варианта в сводке заказа |
| `templates/components/product-card.tpl` | Изменён — «от N ₽» и ссылка «Выбрать» для товаров с вариантами |
| `templates/pages/home.tpl` | Изменён — виджет `.planner-widget.planner-widget--photo` и ссылки `.activity-card` на `/planner?trip_type=…` |
| `templates/pages/catalog/list.tpl` | Изменён — группа слайдера «Объём до» (`volume_max`) |
| `templates/partials/head.tpl` | Изменён — `theme-init.tpl` перенесён до CSS, добавлен `preload` шрифтов |
| `templates/admin/partials/head.tpl` | Изменён — `theme-init.tpl` перенесён до CSS, добавлен `preload` шрифтов |
| `templates/components/theme-init.tpl` | Изменён — синхронная установка `.is-bar-hidden` из `sessionStorage` |
| `assets/css/base/base.css` | Изменён — `@view-transition { navigation: auto; }`, `scrollbar-gutter: stable` |
| `assets/css/blocks/input.css` | Изменён — `.swatch-thumbs__preview--custom`, `.swatch-thumbs__preview--light`, `[aria-disabled="true"]`, `44px` на `pointer: coarse` |
| `assets/css/blocks/admin-shell.css` | Изменён — вертикальная раскладка `.admin-variant-row`, `.admin-product-cell__meta`, `view-transition-name` для каркаса |
| `assets/css/blocks/store-shell.css` | Изменён — `view-transition-name: store-header`, скрытие полосы доставки по `.is-bar-hidden` |
| `assets/js/modules/product-page.js` | Изменён — переписан выбор вариантов на JSON-данные `[data-product-variants]` с блокировкой недоступных сочетаний |
| `assets/js/modules/admin-ui.js` | Изменён — добавление строк вариантов с уникальными `id`/`for` и разрешение удаления последней строки |
| `assets/js/modules/catalog-filters.js` | Изменён — поддержка `[data-filter-volume]` и синхронизация `[data-catalog-volume-group]` |
| `assets/js/modules/store-nav.js` | Изменён — запоминание закрытой полосы доставки в `sessionStorage` |
| `.htaccess` | Изменён — короткое кэширование CSS/JS (`max-age=60, stale-while-revalidate=300`) вместо `no-cache` |
| `.docs/app/database-schema.md` | Изменён — описаны `product_variants`, новые колонки `order_items` и `demo-variants.php` |
| `.docs/product/logic/catalog.md` | Изменён — описаны варианты в админке/витрине, фильтр `volume_max` и входы в планировщик на `/` |
| `.docs/product/logic/cart-checkout.md` | Изменён — описаны ключ `"productId:variantId"`, валидация вариантов, `order_items` и `/cart/add-kit` |
| `.docs/product/logic/planner.md` | Изменён — описаны входы с главной и выбор первого активного варианта при добавлении комплекта |
| `.docs/product/prototype-map.md` | Изменён — зафиксированы отличия реализации Phase 6 |
| `.docs/design/system/design-system.md` | Изменён — отражены правки в `base.css`, `input.css`, `store-shell.css`, `admin-shell.css` |
| `.docs/product/features.md` | Изменён — отмечены `[x]` оставшиеся пункты раздела «Базовый функционал» |

---

## Acceptance criteria

- [x] Обе миграции применяются `php migrate.php` без ошибок; `schema.sql` и `database-schema.md` актуальны; удаление товара удаляет его варианты
- [x] В форме товара можно добавить, изменить, отключить и удалить варианты; дубль артикула, дубль сочетания и пустая цена дают ошибку у строки, введённые строки не теряются
- [x] Цена товара с активными вариантами в каталоге равна минимальной цене варианта и показывается как «от N ₽»; товар без вариантов — как раньше
- [x] В карточке товара переключение объёма/размера и цвета меняет цену, скидку, артикул и вес; недоступное сочетание выбрать нельзя
- [x] В корзину попадает выбранный вариант; один товар в двух вариантах — две строки; количество и удаление работают для каждой строки
- [x] Подделанный `variant_id` (чужой, отключённый, несуществующий) не попадает в корзину; товар с вариантами без `variant_id` не добавляется
- [x] Оформленный заказ хранит вариант: артикул, цена и подпись видны в `/admin/orders/{id}`
- [x] «Добавить комплект в корзину» в планировщике кладёт товар с вариантами первым активным вариантом
- [x] Слайдер «Объём до» фильтрует каталог, работает с чипами, сбросом и пагинацией
- [x] Виджет на главной открывает `/planner` с выбранными параметрами, карточки сценариев — с нужным `trip_type`
- [x] Страницы товара, каталога, главной, корзины и формы товара корректны на 375 / 768 / 1280 / 1440 px и в тёмной теме, без JS-ошибок в консоли (проверено Playwright), прошли `design-slop`
- [x] В `features.md` все пункты раздела «Базовый функционал» отмечены `[x]`
