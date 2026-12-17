# Phase 6 — Варианты товара и закрытие базового функционала

## Цель

Покупатель выбирает в карточке товара объём/размер и цвет, видит цену,
артикул и вес выбранного варианта и кладёт в корзину именно его, находит
снаряжение в каталоге по объёму и попадает в планировщик прямо с главной;
администратор заводит варианты товара в форме товара.

После фазы закрыт весь раздел «Базовый функционал» в `features.md`.

## Порядок реализации

- **Таск 1 — Варианты товара: данные и админка:** миграция `product_variants`;
  модель вариантов (чтение, сохранение набора строк в транзакции с товаром,
  синхронизация цены товара с минимальной ценой активного варианта);
  валидация строк вариантов; блок «Варианты» в форме товара по прототипу
  (`.admin-variant-row`, добавление/удаление строк на JS); число вариантов
  в списке товаров админки.
- **Таск 2 — Варианты на витрине, в корзине и заказе:** селекторы
  `.size-badges` / `.swatch-thumbs` в карточке товара с живым пересчётом;
  корзина на ключе «товар + вариант»; миграция `order_items.variant_id`,
  `variant_label`; вариант в корзине, оформлении и заказе админки; «от N ₽» и переход в карточку
  для товаров с вариантами в каталоге/на главной; первый активный вариант
  в комплекте планировщика.
- **Таск 3 — Входы в планировщик и фильтр по объёму:** виджет
  `.planner-widget` на главной и ссылки карточек сценариев на `/planner`;
  слайдер «Объём до» в каталоге. Вёрстка всех тасков — через
  `frontend-design`, финальная проверка — `design-slop`.

## Публичная часть

| Маршрут | Описание |
| ------- | -------- |
| `/product/{slug}` | Выбор объёма/размера и цвета, пересчёт цены, скидки, артикула и веса; в корзину уходит выбранный вариант |
| `/cart`, `/checkout` | Позиции различаются по варианту, подпись варианта под названием |
| `/catalog`, `/catalog/{slug}` | Слайдер «Объём до» (`volume_max`); для товаров с вариантами — «от N ₽» и ссылка «Выбрать» вместо «В корзину» |
| `/` | Виджет планировщика (GET → `/planner`), карточки сценариев → `/planner?trip_type=…` |
| `/planner` | Без изменений интерфейса; при добавлении комплекта у товаров с вариантами берётся первый активный |

**Модель варианта.** Каждая строка `product_variants` — конкретное сочетание
«объём/размер × цвет» со своим артикулом и ценой. Любое из двух измерений
может быть пустым (только размеры или только цвета). Товар без вариантов
работает как сейчас.

**Карточка товара:**

- Селектор объёма/размера (`.size-badges`) — уникальные `size_label`
  активных вариантов по `sort_order`; селектор цвета (`.swatch-thumbs`) —
  уникальные цвета. Группа не выводится, если измерение у всех вариантов пустое.
- Цвет образца — `color_hex` через CSS-переменную в `style="--swatch-color: …"`
  (единственный допустимый инлайн-стиль; модификатор
  `.swatch-thumbs__preview--custom` в `blocks/input.css`), подпись — `color_name`.
- По умолчанию выбран первый активный вариант. Данные вариантов — JSON
  в `<script type="application/json" data-product-variants>`;
  `product-page.js` находит вариант по паре (размер, цвет), обновляет
  `[data-product-price]`, старую цену и бейдж скидки, `[data-product-sku]`,
  `[data-product-weight-spec]` и скрытое поле `variant_id`. Недоступные
  сочетания — `aria-disabled="true"` и недоступны для выбора.
- Без JS: форма отправляет вариант по умолчанию (поле `variant_id`
  отрисовано сервером).

**Корзина:** в сессии `[ключ "productId:variantId" => quantity]`
(`variantId = 0` — товар без вариантов). Цена, артикул, вес и подпись —
только из БД. `/cart/add` принимает `product_id` + `variant_id`: у товара
с вариантами `variant_id` обязателен и должен принадлежать товару и быть
активным, иначе flash-ошибка и возврат. Отключённый или удалённый вариант
при просмотре корзины молча удаляется из неё (как неопубликованный товар).

**Заказ:** `order_items` сохраняет `variant_id` (`ON DELETE SET NULL`),
`variant_label` («65 л / Тёмно-зелёный»), а `sku`, `price`, `weight_g` —
варианта.

**Каталог:** `volume_max` — по тем же правилам, что `weight_max`
(границы из данных категории, товары без объёма при активном фильтре
не показываются, чип, сброс, сохранение в пагинации и ссылках категорий).
Цена, фильтр и сортировка по цене у товара с вариантами работают
по `products.price`, которую модель держит равной минимальной цене
активного варианта.

**Главная:** виджет «Большое путешествие начинается со сборов»
(`.planner-widget.planner-widget--photo`) — GET-форма на `/planner`
с полями `trip_type`, `season`, `duration`, `budget` (значения
из `config/catalog.php`, имена полей — как у `/planner`, не как
в прототипе); 4 карточки `.activity-card` → `/planner?trip_type=trekking|camping|mountain|roadtrip`.

## Админка

| Маршрут | Описание |
| ------- | -------- |
| `/admin/products/create`, `/admin/products/{id}/edit` | Блок «Варианты»: строки с полями объём/размер, цвет, цвет HEX, артикул, цена, старая цена, вес (г), объём (л), активен; «Добавить вариант», «Удалить» |
| `/admin/products` | В строке товара — число вариантов («3 варианта») |
| `/admin/orders/{id}` | Подпись варианта под названием позиции |

Правила сохранения вариантов:

- Строки приходят массивами `variant_id[]`, `variant_size[]`, `variant_color[]`,
  `variant_color_hex[]`, `variant_sku[]`, `variant_price[]`, `variant_old_price[]`,
  `variant_weight[]`, `variant_volume[]`, `variant_active[]`; полностью пустая
  строка игнорируется.
- Существующие варианты обновляются по `id` (только принадлежащие товару),
  новые создаются, отсутствующие в форме удаляются — в одной транзакции
  с товаром.
- Обязательны: артикул и цена; хотя бы одно из «объём/размер» и «цвет».
  Артикул уникален среди вариантов и не совпадает с артикулами товаров;
  сочетание (размер, цвет) в пределах товара уникально; `color_hex` —
  `#RRGGBB` или пусто; старая цена больше цены.
- Ошибки показываются у строки; при ошибке все строки сохраняются в форме.
- Если у товара есть активные варианты, `products.price` / `old_price`
  перезаписываются минимальной ценой активного варианта (поле цены
  товара в форме помечается подсказкой «считается по вариантам»).

## База данных

| Таблица | Поля |
| ------- | ---- |
| `product_variants` (новая) | `id` INTEGER PK, `product_id` (FK → `products.id`, `ON DELETE CASCADE`), `size_label` TEXT NOT NULL DEFAULT '', `color_name` TEXT NOT NULL DEFAULT '', `color_hex` TEXT NOT NULL DEFAULT '', `sku` TEXT NOT NULL UNIQUE, `price` INTEGER NOT NULL, `old_price` INTEGER, `weight_g` INTEGER, `volume_l` INTEGER, `is_active` INTEGER NOT NULL DEFAULT 1 CHECK IN (0,1), `sort_order` INTEGER NOT NULL DEFAULT 0, `created_at`, `updated_at`; `UNIQUE (product_id, size_label, color_name)`; индекс (`product_id`, `is_active`, `sort_order`) |
| `order_items` (изменение) | + `variant_id` INTEGER REFERENCES `product_variants(id)` ON DELETE SET NULL, + `variant_label` TEXT NOT NULL DEFAULT '' |

Миграции: `…_create_product_variants.sql` (Таск 1),
`…_add_variant_to_order_items.sql` (Таск 2). После каждой —
`php bin/dump-schema.php` и обновление `.docs/app/database-schema.md`.
Демо-сид (`bin/seed.php`): варианты для 3–4 демо-товаров (рюкзак
по объёму и цвету, обувь по размеру, куртка по размеру и цвету) —
идемпотентно.

## Прототипы

Источник — `.docs/product/prototype-map.md`.

**Страницы:**

- `prototypes/product.html` → `/product/{slug}` — детальное изучение модели,
  выбор объёма и цвета
  - блоки: `.product-buy-box.product-buy-box--page` (`[data-product-sku]`,
    `[data-product-price]`), `.size-badges` / `.size-badges__item`,
    `.swatch-thumbs` / `.swatch-thumbs__item` / `.swatch-thumbs__preview`,
    `.spec-tiles` (`[data-product-weight-spec]`)
  - отличия: цвета образцов — из `color_hex`, а не фиксированных модификаторов;
    данные вариантов — JSON, а не `data-*` на кнопках
  - переходы: без изменений
- `prototypes/admin/product-form.html` → форма товара — блок модификаций
  - блоки: `.admin-variant-list` (`[data-variants-list]`), `.admin-variant-row`
    (`[data-variant-row]`), `[data-variant-add]`, `[data-variant-remove]`, `.field`
  - отличия: вместо «Остаток» — артикул, старая цена, вес, объём, HEX
    цвета, «Активен»; на узких экранах строка переносится по сетке
    `.admin-field-grid`
- `prototypes/home.html` → `/` — виджет планировщика и сценарии
  - блоки: `.planner-widget.planner-widget--photo`, `.planner-widget__form`,
    `.select.select--with-icon`, `.activity-card`
  - переходы: → `/planner` (виджет, карточки сценариев)
- `prototypes/catalog.html` → `/catalog` — новая группа `.range-field`
  «Объём до» в `.catalog-filters` (прототипа группы нет — по образцу «Вес до»)
- Корзина, оформление и заказ в админке — подпись варианта в существующей
  разметке строк (`text-small` / мета-строка позиции), без новых блоков.

**Компоненты:** все есть — `blocks/input.css` (`.size-badges`,
`.swatch-thumbs`, `.range-slider`, `.select`), `blocks/admin-shell.css`
(`.admin-variant-row`), `sections/home.css` (`.planner-widget`),
`sections/product.css`, `sections/catalog.css`. Новых CSS-файлов
не требуется; в `blocks/input.css` — модификатор
`.swatch-thumbs__preview--custom`.

**JS-модули:** `assets/js/modules/product-page.js` (селекторы вариантов —
переписать на JSON-данные), `assets/js/modules/admin-ui.js` (добавление/
удаление строк вариантов — проверить и доработать под реальные имена полей
и шаблон новой строки `<template>`), `assets/js/modules/catalog-filters.js`
и `ui-controls.js` (слайдер объёма — без изменений логики).

Вёрстку, CSS-классы и структуру разметки брать из прототипов напрямую.
Если прототипа нет — придерживаться дизайн-системы (`prototypes/ui/` — `ui.html`,
`general.html`, `app-components.html`).

## Файлы для создания

**Таск 1**

- [ ] `database/migrations/YYYY_MM_DD_HHMMSS_create_product_variants.sql`
- [ ] `app/models/product-variants.php` — `getProductVariants()`, `getActiveProductVariants()`,
      `saveProductVariants()`, `getProductVariantById()`, `isVariantSkuTaken()`,
      `syncProductPriceFromVariants()`, `countProductVariants()`
- [ ] `app/models/products.php` — `isProductSkuTaken()` учитывает артикулы вариантов
- [ ] `app/validators/ProductVariantValidator.php`
- [ ] `app/controllers/admin/products/create.php`, `edit.php`, `list.php`
- [ ] `templates/admin/pages/products/form.tpl`, `list.tpl`
- [ ] `assets/js/modules/admin-ui.js` — строки вариантов
- [ ] `bin/seed.php` / `database/seeds/` — демо-варианты

**Таск 2**

- [ ] `database/migrations/YYYY_MM_DD_HHMMSS_add_variant_to_order_items.sql`
- [ ] `app/services/cart.php` — ключ «товар:вариант», детали позиций с вариантом
- [ ] `app/controllers/cart/add.php`, `update.php`, `remove.php`, `add-kit.php`
- [ ] `app/models/orders.php` — `createOrder()` и `getOrderItems()` с вариантом
- [ ] `app/controllers/product/view.php`, `templates/pages/product/view.tpl`
- [ ] `assets/js/modules/product-page.js`
- [ ] `assets/css/blocks/input.css` — `.swatch-thumbs__preview--custom`
- [ ] `templates/pages/cart/*.tpl`, `templates/pages/checkout/*.tpl`,
      `templates/admin/pages/orders/view.tpl` — подпись варианта
- [ ] `templates/components/product-card.tpl` — «от N ₽» и «Выбрать» для товаров с вариантами
- [ ] `app/models/products.php` — флаг `has_variants` в выборках каталога, главной и планировщика

**Таск 3**

- [ ] `templates/pages/home.tpl`, `app/controllers/home.php` — виджет планировщика, ссылки сценариев
- [ ] `app/helpers/catalog.php`, `app/models/products.php`, `app/controllers/catalog/list.php`,
      `templates/pages/catalog/list.tpl` — фильтр `volume_max`

**Документация (в том же таске, где меняется код)**

- [ ] `.docs/app/database-schema.md` — `product_variants`, новые колонки `order_items`
- [ ] `.docs/product/logic/catalog.md` — варианты, фильтр объёма
- [ ] `.docs/product/logic/cart-checkout.md` — корзина и заказ с вариантами
- [ ] `.docs/product/logic/planner.md` — вариант по умолчанию в комплекте, вход с главной
- [ ] `.docs/product/prototype-map.md` — отличия реализации от прототипов
- [ ] `.docs/design/system/design-system.md` — `.swatch-thumbs__preview--custom` и прочие правки CSS
- [ ] `.docs/product/features.md` — отметить закрытые базовые пункты

## Что НЕ входит в фазу

- Отдельные фото и галерея у варианта
- Остатки по вариантам, «Нет в наличии», колонка «Остаток» из прототипа
  (расширенный пункт «Внутренний учёт остатков»)
- Выбор варианта в комплекте планировщика (берётся первый активный)
- Фильтры каталога по цвету и размеру; поиск по артикулу варианта
- Быстрый заказ «Купить в 1 клик» (`#one-click-modal`)
- Готовые экспертные комплекты (`.home-kits`), журнал, подписка на главной
- Отзывы, рейтинг, избранное, сравнение

## Важные правила

- Следовать `.docs/app/architecture-rules.md` и `.docs/app/ARCHITECTURE.md`
- Следовать `.docs/specs/` для PHP, JS, CSS, HTML
- SQL только в models; сохранение товара и вариантов — одна транзакция
- Цена, артикул и вес позиции в корзине и заказе — только из БД
- Изменение схемы — только новыми миграциями; применённые не редактировать
- Весь вывод через `e()`, числа — `(int)`, цены — `formatPrice()`;
  JSON вариантов — через `json_encode` с `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`
- POST — только с CSRF и PRG
- Шаблоны админки — только в `templates/admin/{pages,components,partials}/`,
  публичные — в `templates/{pages,components,partials}/`. Не смешивать.
- Не трогать файлы вне раздела «Файлы для создания»

## Definition of Done

- [ ] Обе миграции применяются `php migrate.php` без ошибок; `schema.sql`
      и `database-schema.md` актуальны; удаление товара удаляет его варианты
- [ ] В форме товара можно добавить, изменить, отключить и удалить варианты;
      дубль артикула, дубль сочетания и пустая цена дают ошибку у строки,
      введённые строки не теряются
- [ ] Цена товара с активными вариантами в каталоге равна минимальной цене
      варианта и показывается как «от N ₽»; товар без вариантов — как раньше
- [ ] В карточке товара переключение объёма/размера и цвета меняет цену,
      скидку, артикул и вес; недоступное сочетание выбрать нельзя
- [ ] В корзину попадает выбранный вариант; один товар в двух вариантах —
      две строки; количество и удаление работают для каждой строки
- [ ] Подделанный `variant_id` (чужой, отключённый, несуществующий) не попадает
      в корзину; товар с вариантами без `variant_id` не добавляется
- [ ] Оформленный заказ хранит вариант: артикул, цена и подпись видны
      в `/admin/orders/{id}`
- [ ] «Добавить комплект в корзину» в планировщике кладёт товар с вариантами
      первым активным вариантом
- [ ] Слайдер «Объём до» фильтрует каталог, работает с чипами, сбросом
      и пагинацией
- [ ] Виджет на главной открывает `/planner` с выбранными параметрами,
      карточки сценариев — с нужным `trip_type`
- [ ] Страницы товара, каталога, главной, корзины и формы товара корректны
      на 375 / 768 / 1280 / 1440 px и в тёмной теме, без JS-ошибок в консоли
      (проверено Playwright), прошли `design-slop`
- [ ] В `features.md` все пункты раздела «Базовый функционал» отмечены `[x]`
