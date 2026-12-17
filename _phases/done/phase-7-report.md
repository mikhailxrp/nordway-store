# Phase 7 — Поиск по каталогу и сравнение товаров

**Дата:** 2026-12-17

---

## Что сделано

- Реализован регистронезависимый поиск по каталогу (включая кириллицу): в `app/core/db.php` зарегистрирована SQLite-функция `nw_lower()` (`mb_strtolower`), в `app/models/products.php` (`buildPublishedProductsFilter()`, `countFilteredPublishedProducts()` с `INNER JOIN categories`) добавлен поиск по словам через `AND` с экранированием `%`, `_` и `\` (`ESCAPE '\'`) по названию, артикулу товара, артикулам активных вариантов, краткому описанию и названию категории.
- Настроен разбор параметра `q` (`normalizeCatalogSearch()`, 2–100 символов) и чип «Поиск: …» в `app/helpers/catalog.php`, заголовки/пустое состояние поиска в `app/controllers/catalog/list.php` и `templates/pages/catalog/list.tpl`, выдвижная панель поиска `.store-header__search-panel` в `templates/partials/header.tpl` и сохранение/синхронизация `q` при AJAX-обновлении в `assets/js/modules/catalog-filters.js`.
- Реализовано сессионное сравнение до 4 товаров: сервис `app/services/compare.php` (`COMPARE_LIMIT = 4`, `getCompareIds()`, `addToCompare()`, `removeFromCompare()`, `clearCompare()`, `isInCompare()`, `getCompareCount()`, `syncCompareIds()`), расширение `getPublishedProductsByIds()` и пакетные `getProductSeasonsByIds()` / `getProductPurposesByIds()` в `app/models/products.php`, маршрут `compare` в `config/routes.php` и контроллеры `app/controllers/compare/{index,view,add,remove,clear}.php` с проверками POST + CSRF + PRG и возвратом через `resolveCartReturnPath()`.
- Добавлен UI сравнения: форма-кнопка `.product-card__icon-btn` на карточках в `templates/components/product-card.tpl` (на `/` и `/catalog`), блок «Сравнить модель» / «Убрать из сравнения» в `templates/pages/product/view.tpl`, иконка со счётчиком `.counter-badge` в шапке и пункт в `.mobile-nav` (`templates/partials/header.tpl`), страница `/compare` (`templates/pages/compare/view.tpl`, `assets/css/sections/compare.css`, `assets/js/modules/compare-table.js`) с подсветкой отличий `.comparison-table__diff`, переключателем «Показать только отличия», удалением, очисткой, кнопками «В корзину» / «Выбрать» и пустым состоянием.
- По замечаниям и дополнительным правкам разработчика внутри фазы: страница `/compare` на ширине `320px–768px` переведена в 2-колоночный режим без горизонтального скролла (с выбором пары моделей и пересчётом отличий); фото товаров переведены на вписывание без обрезки (`'fit' => 'contain'`, `1:1` для `400×400` / `800×800`, пересобраны 34 изображения в `uploads/products/` и обновлены стили карточек/галереи/сравнения); всем 5 рюкзакам добавлена полная 5-кадровая галерея (`database/seeds/demo-catalog.php` и импорт в БД); на `/product/{slug}` добавлен **Image Zoom on Hover (2.5×)** с отслеживанием координат курсора и `srcset` до `1600×1600`.
- Обновлена документация проекта: `.docs/product/logic/{catalog,compare}.md`, `CLAUDE.md`, `.docs/modules/images.md`, `.docs/product/prototype-map.md`, `.docs/design/system/design-system.md`, `.docs/product/features.md`.

---

## Кратко

Покупатели NORDWAY получили быстрый поиск снаряжения по названию, описанию, категории или артикулу (включая артикулы вариантов) прямо из шапки сайта с сохранением всех фильтров и сортировки каталога. Также в магазине появилось сравнение до 4 моделей бок о бок: товар можно добавить с любой карточки или страницы модели, посмотреть отличия в таблице на `/compare`, отфильтровать только различающиеся параметры и сразу положить подходящий вариант в корзину — на мобильных экранах от 320 px сравнение работает парой колонок без горизонтальной прокрутки. Кроме того, по итогам визуального прохода фото товаров больше не обрезаются сверху и снизу, у всех рюкзаков есть 5-кадровая галерея деталей, а в карточке товара работает 2.5-кратное увеличение фото по движению курсора.

---

## Описание проблемы

До этой фазы в каталоге не было текстового поиска по названию или артикулу, а покупатель не мог сопоставить несколько моделей снаряжения рядом по цене, весу, объёму, материалу, водозащите, сезонности и назначению. Дополнительно при приёмке и проверке выявились смежные проблемы: таблица сравнения создавала горизонтальный скролл на экранах 320–768 px, квадратные фото товаров обрезались в контейнерах `4:3`, четыре из пяти рюкзаков имели лишь одно фото вместо полной галереи деталей, а на странице товара не было быстрого увеличения при наведении курсора.

---

## Схема решения

Реализация выполнена в два основных таска фазы с серией доработок по результатам проверки в браузере (Playwright на `320 / 375 / 768 / 1280 / 1440 px`, светлая и тёмная темы, проход по `frontend-design` и `design-slop`):

1. **Поиск по каталогу (Таск 1).** В `app/core/db.php` при открытии PDO-соединения регистрируется пользовательская SQLite-функция `nw_lower()`, так как встроенные `lower()` и `LIKE` в SQLite не приводят кириллицу к нижнему регистру. В `app/helpers/catalog.php` функция `normalizeCatalogSearch()` очищает пробелы и ограничивает длину `q` от 2 до 100 символов; `parseCatalogFilters()`, `hasActiveCatalogFilters()`, `buildCatalogQuery()` и `buildCatalogChips()` интегрируют поиск в общую систему фильтров. В `buildPublishedProductsFilter()` каждое слово запроса проверяется через `AND` по 5 полям (название, артикул товара, краткое описание, название категории и подзапрос по активным вариантам) с экранированием спецсимволов `LIKE`. В шапке (`templates/partials/header.tpl`) подключена панель `.store-header__search-panel` на `GET /catalog`, а `catalog-filters.js` синхронизирует скрытое поле `[data-filter-search]` и строку поиска в шапке при AJAX-переходах.
2. **Сравнение товаров (Таск 2).** Сервис `app/services/compare.php` изолирует работу с `$_SESSION['compare']` (лимит `COMPARE_LIMIT = 4`). В `app/models/products.php` расширена `getPublishedProductsByIds()` (добавлены категория и характеристики) и добавлены пакетные `getProductSeasonsByIds()` / `getProductPurposesByIds()` для исключения N+1 запросов на `/compare`. Маршрут `compare` в `config/routes.php` подключён к цепочке контроллеров `app/controllers/compare/{index,view,add,remove,clear}.php`: мутации защищены POST + CSRF + PRG и возвращают на исходный URL через `resolveCartReturnPath()`; при просмотре `/compare` снятые с публикации товары автоматически вычищаются через `syncCompareIds()`. Разметка страницы `/compare` собрана из компонента `product_comparison_table` дизайн-системы, а кнопки на карточках и странице товара используют обычные `<form method="post">` без демо-атрибута `data-compare-toggle`.

**Отклонения от плана и правки по ходу проверки:**
- **`store-nav.js` не потребовал изменений:** автофокус в поле поиска при открытии панели уже был реализован в модуле на предыдущих этапах.
- **`INNER JOIN categories` в подсчёте каталога:** в `countFilteredPublishedProducts()` (`app/models/products.php`) добавлен `INNER JOIN categories`, чтобы условие поиска по `categories.name` работало и при подсчёте количества товаров.
- **Правки по `design-slop` и адаптации шапки:** на ширине `≤ 479px` иконка сравнения в шапке скрыта через `.store-header__action-desktop` (дублируется пунктом «Сравнение (N)» в `.mobile-nav`), на `≤ 360px` кнопки шапки сужены до `36px` (`store-shell.css`), а в `compare.css` повышена специфичность `.compare-table th.compare-table__*` и задана единая ширина `.compare-product__media`, чтобы выровнять кнопки в колонках.
- **Адаптивное сравнение на `320px–768px` без горизонтального скролла (правка разработчика):** в `templates/pages/compare/view.tpl`, `assets/css/sections/compare.css` и `assets/js/modules/compare-table.js` таблица на `≤ 768px` перестроена в 2-колоночный CSS Grid (названия характеристик растянуты над парой значений), а при `3–4` товарах над колонками выводятся селекты `[data-compare-slot]` с автообменом при выборе дубля и пересчётом подсветки `.comparison-table__diff` именно для выбранной пары.
- **Изображения товаров без обрезки (правка разработчика):** в `config/images.php` и `app/services/images.php` для пресета `product_photo` добавлен режим `'fit' => 'contain'` (`calculateContainSize()`, `resizeImageToContain()`) и квадратные размеры `400×400` / `800×800`, в `getImageVariant()` добавлен cache-busting `?v=<mtime>`, все 34 существующих изображения товаров в `uploads/products/` пересобраны из исходников, а контейнеры в `card.css`, `store-shell.css`, `product.css`, `app-components.css` и `compare.css` переведены на `aspect-ratio: 1 / 1` и `object-fit: contain`.
- **Полная галерея у всех рюкзаков (правка разработчика):** в `database/seeds/demo-catalog.php` и в БД через `importLocalImage()` + `addProductImage()` всем оставшимся рюкзакам (`Weekend 45`, `Daypack 28`, `Summit 35`, `Expedition 80`) добавлены 4 кадра деталей (`back`, `hardware`, `dwr`, `lifestyle`) из `assets/img/products/`.
- **Image Zoom on Hover 2.5× на `/product/{slug}` (правка разработчика):** в `templates/pages/product/view.tpl` добавлены `data-gallery-stage`, `srcset` / `data-srcset` (вплоть до `full@2x.webp` `1600×1600`), в `assets/css/sections/product.css` — плавное масштабирование `.is-zooming` в `2.5×` по `--zoom-x` / `--zoom-y` внутри `overflow: hidden` (с `z-index: 2` на кнопке модального зума и учётом `prefers-reduced-motion`), в `assets/js/modules/product-page.js` — `initGalleryZoom()` для мышиных указателей с паузой на кнопке зума и синхронизацией `srcset` при смене миниатюр.

---

## Затронутые файлы

| Файл | Изменение |
|------|-----------|
| `app/core/db.php` | Изменён — регистрация SQLite-функции `nw_lower()` для кириллицы |
| `app/models/products.php` | Изменён — поиск по `q` в `buildPublishedProductsFilter()` и `countFilteredPublishedProducts()`, расширение `getPublishedProductsByIds()`, пакетные `getProductSeasonsByIds()` и `getProductPurposesByIds()` |
| `app/helpers/catalog.php` | Изменён — `normalizeCatalogSearch()`, разбор `q`, `hasActiveCatalogFilters()`, `buildCatalogQuery()`, чип «Поиск: …» |
| `app/controllers/catalog/list.php` | Изменён — передача `q`, заголовки результатов, `<title>` и URL сброса поиска |
| `app/services/compare.php` | Создан — сессионный сервис сравнения до 4 товаров (`COMPARE_LIMIT = 4`) |
| `app/controllers/compare/index.php` | Создан — под-роутер раздела `/compare` |
| `app/controllers/compare/view.php` | Создан — подготовка таблицы сравнения, подсветка отличий и синхронизация опубликованных товаров |
| `app/controllers/compare/add.php` | Создан — `POST /compare/add` (CSRF, проверка товара, лимит 4, PRG) |
| `app/controllers/compare/remove.php` | Создан — `POST /compare/remove` (CSRF, PRG) |
| `app/controllers/compare/clear.php` | Создан — `POST /compare/clear` (CSRF, PRG) |
| `config/routes.php` | Изменён — добавлен маршрут `compare` |
| `config/images.php` | Изменён — `'fit' => 'contain'` и квадратные размеры `400×400` / `800×800` для `product_photo` |
| `app/services/images.php` | Изменён — `calculateContainSize()`, `resizeImageToContain()`, поддержка `fit => 'contain'` и `?v=<mtime>` в `getImageVariant()` |
| `database/seeds/demo-catalog.php` | Изменён — 5-кадровая галерея для всех 5 моделей рюкзаков |
| `templates/partials/header.tpl` | Изменён — кнопка и панель поиска `.store-header__search-panel`, иконка сравнения со счётчиком и пункт «Сравнение» в `.mobile-nav` |
| `templates/pages/catalog/list.tpl` | Изменён — заголовок результатов поиска, скрытое поле `q`, пустое состояние с кнопкой «Сбросить поиск» |
| `templates/components/product-card.tpl` | Изменён — форма-кнопка сравнения `.product-card__icon-btn` с `aria-pressed` |
| `templates/pages/product/view.tpl` | Изменён — кнопка «Сравнить модель» / «Убрать из сравнения», `data-gallery-stage`, `srcset` и `data-srcset` для hover-зума |
| `templates/pages/compare/view.tpl` | Создан — страница `/compare` с `.comparison-table`, переключателем отличий, мобильным `.compare-pair-picker` и пустым состоянием |
| `assets/css/main.css` | Изменён — подключён `./sections/compare.css` |
| `assets/css/sections/compare.css` | Создан — стили `/compare`, адаптивного 2-колоночного режима `≤ 768px` и активных состояний кнопок сравнения |
| `assets/css/sections/product.css` | Изменён — квадратная сцена галереи `object-fit: contain` и стили 2.5× hover-зума |
| `assets/css/blocks/card.css` | Изменён — квадратное соотношение `aspect-ratio: 1 / 1` у `.product-card__media` |
| `assets/css/blocks/store-shell.css` | Изменён — `object-fit: contain` у `.product-card__img` и сужение иконок шапки на `≤ 360px` |
| `assets/css/blocks/app-components.css` | Изменён — `object-fit: contain` у миниатюр `.product-gallery__thumb img` |
| `assets/js/main.js` | Изменён — импорт и вызов `initCompareTable()` |
| `assets/js/modules/catalog-filters.js` | Изменён — сохранение и синхронизация `q` при `fetch`-обновлении каталога |
| `assets/js/modules/compare-table.js` | Создан — фильтрация «Показать только отличия», выбор пары колонок на `≤ 768px` и пересчёт отличий |
| `assets/js/modules/product-page.js` | Изменён — `initGalleryZoom()` (2.5× зум с координатами курсора) и синхронизация `srcset` при смене миниатюр |
| `CLAUDE.md` | Изменён — добавлена строка `.docs/product/logic/compare.md` в таблицу «Бизнес-логика» |
| `.docs/product/logic/catalog.md` | Изменён — задокументированы поиск `q` и hover-зум на `/product/{slug}` |
| `.docs/product/logic/compare.md` | Создан — сценарии, маршруты и мобильное поведение сравнения товаров |
| `.docs/modules/images.md` | Изменён — задокументирован режим `'fit' => 'contain'` |
| `.docs/product/prototype-map.md` | Изменён — отражены поиск, сравнение, `/compare`, `compare.css`, `compare-table.js` |
| `.docs/design/system/design-system.md` | Изменён — обновлены описания `store-shell.css`, `product.css`, `compare.css` и `compare-table.js` |
| `.docs/product/features.md` | Изменён — отмечены `[x]` «Поиск по каталогу» и «Сравнение товаров по характеристикам» |

---

## Acceptance criteria

- [x] Иконка поиска в шапке открывает панель, поиск «рюкзак» / «РЮКЗАК» / «Рюкзак» даёт одинаковый результат; поиск по артикулу товара и артикулу варианта находит товар
- [x] Запрос из двух слов ищет товары, где есть оба слова; `%` и `_` в запросе ищутся как обычные символы; запрос короче 2 символов игнорируется
- [x] Поиск совмещается с фильтрами, сортировкой, категорией и пагинацией; чип «Поиск: …» и «Сбросить фильтры» снимают запрос; при пустом результате показано пустое состояние
- [x] Строка `<script>` в запросе выводится как текст (в заголовке, чипе и поле)
- [x] Кнопка «Сравнить» на карточке в каталоге, на главной и в карточке товара добавляет товар; повторное нажатие убирает; счётчик в шапке меняется
- [x] Пятый товар не добавляется — flash-сообщение о лимите в 4 товара
- [x] `/compare` показывает таблицу с отличиями, «Показать только отличия» скрывает одинаковые строки, удаление и «Очистить сравнение» работают; пустой список — пустое состояние со ссылкой в каталог
- [x] Снятый с публикации товар пропадает из `/compare` без ошибок
- [x] POST без CSRF-токена и с несуществующим `product_id` отклоняется
- [x] Шапка, `/catalog` с поиском, `/product/{slug}` и `/compare` корректны на `320 / 375 / 768 / 1280 / 1440 px` (включая 2-колоночный режим `/compare` без горизонтального скролла на `320–768 px`) и в тёмной теме, без JS-ошибок в консоли (проверено Playwright), прошли `design-slop`
- [x] Фото товаров отображаются целиком без обрезки (`1:1`, `object-fit: contain`), у всех рюкзаков доступна 5-кадровая галерея, на `/product/{slug}` работает 2.5× hover-зум с отслеживанием курсора
- [x] В `features.md` отмечены `[x]` «Поиск по каталогу» и «Сравнение товаров по характеристикам»
