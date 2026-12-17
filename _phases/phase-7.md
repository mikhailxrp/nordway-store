# Phase 7 — Поиск по каталогу и сравнение товаров

## Цель

Покупатель находит снаряжение по названию или артикулу из поиска в шапке
и сравнивает до 4 моделей бок о бок по цене, весу, объёму, сезонности
и назначению, чтобы выбрать одну и положить её в корзину.

## Порядок реализации

- **Таск 1 — Поиск по каталогу:** регистрация SQLite-функции нижнего
  регистра для кириллицы в `app/core/db.php`; параметр `q` в фильтре
  каталога (`buildPublishedProductsFilter()` — по словам, через `AND`,
  по названию, артикулу товара, артикулам активных вариантов, краткому
  описанию и названию категории); разбор `q` в `parseCatalogFilters()`,
  сохранение в URL, чипах, пагинации, сортировке и при смене категории;
  панель поиска `.store-header__search-panel` в шапке → `GET /catalog?q=…`;
  заголовок результатов и пустое состояние для поиска на `/catalog`.
- **Таск 2 — Сравнение товаров:** сервис списка сравнения в сессии
  (до 4 товаров); маршруты `/compare` (GET) и `POST /compare/add`,
  `/compare/remove`, `/compare/clear`; кнопка «Сравнить» на карточке
  товара в каталоге/на главной и в карточке `/product/{slug}`; иконка
  сравнения со счётчиком в шапке и пункт в мобильном меню; страница
  `/compare` с таблицей `.comparison-table` и переключателем «Показать
  только отличия». Вёрстка — через `frontend-design`, финальная
  проверка — `design-slop`.

## Публичная часть

| Маршрут | Описание |
| ------- | -------- |
| шапка всех публичных страниц | Кнопка поиска открывает панель `.store-header__search-panel` с полем `q` → `GET /catalog?q=…`; иконка «Сравнение» со счётчиком (`.counter-badge`), если в списке есть товары |
| `/catalog?q=…`, `/catalog/{slug}?q=…` | Результаты поиска среди опубликованных товаров; совмещается со всеми фильтрами и сортировкой; `<h1>` «Результаты по запросу «…»», счётчик найденного, чип «Поиск: …», пустое состояние с советом и ссылкой «Сбросить поиск» |
| `/compare` | Таблица сравнения товаров из сессии: фото и название (ссылка на карточку), цена («от N ₽» для товаров с вариантами), вес, объём, материал, водозащита, сезонность, назначение, категория; подсветка отличающихся значений, переключатель «Показать только отличия», удаление товара, «Очистить сравнение», кнопка «В корзину» / «Выбрать»; пустое состояние со ссылкой в каталог |
| `POST /compare/add` | Добавить товар (`product_id`) в сравнение; 5-й товар не добавляется, flash с ошибкой; возврат на исходную страницу |
| `POST /compare/remove` | Убрать товар из сравнения |
| `POST /compare/clear` | Очистить список сравнения |
| `/product/{slug}` | Кнопка «Сравнить модель» / «Убрать из сравнения» в `.product-buy-box__secondary-row` |

## Админка

Изменений нет.

## База данных

Изменений схемы нет — миграции не нужны.

- Поиск без учёта регистра для кириллицы: встроенный `LIKE`/`lower()` SQLite
  работают только с ASCII, поэтому в `app/core/db.php` регистрируется
  функция `nw_lower()` (`PDO::sqliteCreateFunction`, `mb_strtolower`),
  и условие строится как `nw_lower(колонка) LIKE :term ESCAPE '\'`
  (с экранированием `%`, `_`, `\` во введённой строке).
- Список сравнения хранится в `$_SESSION['compare']` (массив `product_id`,
  не больше 4), как корзина — без таблиц. Снятые с публикации и удалённые
  товары молча отбрасываются при выводе.

## Прототипы

Источник — `.docs/product/prototype-map.md`.

**Страницы:**

- `prototypes/catalog.html` → `/catalog`, `/catalog/{slug}` — подбор снаряжения
  с фильтрами; в этой фазе включаются поиск в шапке и кнопка сравнения на карточке
  - блоки: `.store-header__search-panel`, `.store-header__search-form`,
    `.store-header__search-field.input-icon-wrap`, `[data-search-toggle]`,
    `[data-search-close]`, `.catalog-hero` (`[data-catalog-count]`),
    `.catalog-chips` / `.chip.chip--active`, `.catalog-empty`,
    `.product-card__icon-btn` (сравнение)
  - переходы: форма поиска → `/catalog?q=…`; избранное на карточке
    и тумблер «Только в наличии» — не в этой фазе (не выводятся)
- `prototypes/product.html` → `/product/{slug}` — карточка товара
  - блоки: `.product-buy-box__secondary-row`, кнопка `.btn.btn--ghost.btn--sm`
    «Сравнить модель»
  - переходы: → `/compare` (через иконку в шапке / flash после добавления);
    «Купить в 1 клик» — не в этой фазе
- `prototypes/home.html` → `/` — только кнопка сравнения на `.product-card`
  в «Готовы к испытаниям» (через общий `templates/components/product-card.tpl`)
- **`/compare` — отдельного прототипа нет.** Собирается из компонента
  `product_comparison_table` дизайн-системы (`prototypes/ui/app-components.html`,
  секция `#product-comparison-table`: `.table-scroll`, `.table.comparison-table`,
  `.comparison-table__diff`, `.toggle` «Показать только отличия») внутри каркаса
  `.store-shell` / `.store-section`, хлебные крошки `.page-breadcrumbs`,
  пустое состояние — по образцу `.catalog-empty`.

**Компоненты (все уже есть в `assets/css/blocks/`):** `store-shell.css`
(`.store-header--page`, панель поиска, `.mobile-nav`), `input.css`
(`.input-icon-wrap`, `.toggle`), `badge.css` (`.chip`, `.counter-badge`),
`card.css` (`.product-card`, `.product-card__icon-btn`), `table.css`
(`.table`, `.table-scroll`), `app-components.css` (`.comparison-table`,
`.product-buy-box`), `button.css`. Нового блочного CSS-файла нет; для
раскладки страницы сравнения — секция `assets/css/sections/compare.css`.

**JS-модули:**
- `store-nav.js` — открытие/закрытие панели поиска (`[data-search-toggle]`)
  уже реализовано, переиспользуется; добавить фокус в поле при открытии,
  если его нет.
- `catalog-filters.js` — сохранять `q` при обновлении каталога через `fetch`
  (скрытое поле `q` в `[data-catalog-form]`).
- `store-actions.js` — демо-обработчик `[data-compare-toggle]` (только тост)
  на реальные кнопки не вешать: кнопки сравнения — обычные `<form method="post">`
  без `data-compare-toggle`.
- Новый `compare-table.js` (`initCompareTable`) — переключатель
  «Показать только отличия» (`[data-compare-diff-toggle]`) скрывает строки
  без `.comparison-table__diff`.

Вёрстку, CSS-классы и структуру разметки брать из прототипов напрямую.
Если прототипа нет — придерживаться дизайн-системы (`prototypes/ui/` — `ui.html`,
`general.html`, `app-components.html`).

## Файлы для создания

**Таск 1 — Поиск**
- [ ] `app/core/db.php` — регистрация `nw_lower()`
- [ ] `app/models/products.php` — условие по `q` в `buildPublishedProductsFilter()`
- [ ] `app/helpers/catalog.php` — разбор `q` (trim, схлопывание пробелов,
      2–100 символов по `mb_strlen`), `q` в `buildCatalogQuery()`,
      `hasActiveCatalogFilters()`, чип «Поиск: …»
- [ ] `app/controllers/catalog/list.php` — передача запроса в шаблон, заголовок
      и `<title>` для поиска
- [ ] `templates/pages/catalog/list.tpl` — заголовок результатов, скрытое поле `q`,
      пустое состояние поиска
- [ ] `templates/partials/header.tpl` — кнопка поиска и панель
      `.store-header__search-panel` (поле заполнено текущим `q`)
- [ ] `assets/js/modules/catalog-filters.js` — сохранение `q`
- [ ] `assets/js/modules/store-nav.js` — фокус в поле при открытии (если нужно)

**Таск 2 — Сравнение**
- [ ] `app/services/compare.php` — `getCompareIds()`, `addToCompare()`,
      `removeFromCompare()`, `clearCompare()`, `isInCompare()`,
      `getCompareCount()`, константа `COMPARE_LIMIT = 4`
- [ ] `app/models/products.php` — выборка опубликованных товаров по списку id
      с сезонами, назначениями и категорией (переиспользовать
      `getPublishedProductsByIds()`, дополнить при необходимости)
- [ ] `app/controllers/compare/index.php` — под-роутер
- [ ] `app/controllers/compare/view.php`
- [ ] `app/controllers/compare/add.php`
- [ ] `app/controllers/compare/remove.php`
- [ ] `app/controllers/compare/clear.php`
- [ ] `config/routes.php` — маршрут `compare`
- [ ] `templates/pages/compare/view.tpl`
- [ ] `templates/components/product-card.tpl` — форма-кнопка «Сравнить»
      (`.product-card__icon-btn`, `aria-pressed` по состоянию)
- [ ] `templates/pages/product/view.tpl` — кнопка «Сравнить модель»
- [ ] `templates/partials/header.tpl` — иконка сравнения со счётчиком, пункт
      «Сравнение» в `.mobile-nav`
- [ ] `assets/css/sections/compare.css` + подключение в `assets/css/main.css`
- [ ] `assets/js/modules/compare-table.js` + импорт и вызов в `assets/js/main.js`

**Документация (в том же таске, где появляется логика)**
- [ ] `.docs/product/logic/catalog.md` — поиск `q`
- [ ] `.docs/product/logic/compare.md` — новый сценарий сравнения
      + строка в таблице «Бизнес-логика» в `CLAUDE.md`
- [ ] `.docs/product/prototype-map.md` — отличия реализации: поиск, сравнение,
      страница `/compare` без прототипа
- [ ] `.docs/design/system/design-system.md` — `sections/compare.css`,
      иконка сравнения в шапке

## Что НЕ входит в фазу

- Подсказки поиска при вводе (autocomplete), исправление опечаток, морфология,
  сортировка «по релевантности», полнотекстовый индекс FTS5
- Поиск по журналу/статьям и в админке
- Сохранение списка сравнения за пределами сессии (в личном кабинете)
- Сравнение отдельных вариантов товара — сравниваются товары целиком
  (базовые характеристики, цена «от N ₽»)
- Избранное, тумблер «Только в наличии», «Купить в 1 клик», отзывы и рейтинги
- Личный кабинет покупателя и готовые экспертные комплекты — следующие фазы
  (см. `_phases/_draft.md`)

## Важные правила

- Следовать `.docs/app/architecture-rules.md` и `.docs/app/ARCHITECTURE.md`
- Следовать `.docs/specs/` для PHP, JS, CSS, HTML
- SQL только в models, логика не в шаблонах; сессия сравнения — только через
  `app/services/compare.php`
- Все мутации сравнения — POST + `csrfField()` / `verifyCsrfToken()`, PRG через
  `redirectTo()`; адрес возврата — через существующий `resolveCartReturnPath()`
  (только внутренние пути)
- `product_id` — `(int)`, проверка, что товар опубликован; запрос поиска
  выводится только через `e()`, в SQL — только параметрами
- Шаблоны админки — только в `templates/admin/{pages,components,partials}/`,
  публичные — в `templates/{pages,components,partials}/`. Не смешивать.
- Не трогать файлы вне раздела «Файлы для создания»

## Definition of Done

- [ ] Иконка поиска в шапке открывает панель, поиск «рюкзак» / «РЮКЗАК» / «Рюкзак»
      даёт одинаковый результат; поиск по артикулу товара и артикулу варианта
      находит товар
- [ ] Запрос из двух слов ищет товары, где есть оба слова; `%` и `_` в запросе
      ищутся как обычные символы; запрос короче 2 символов игнорируется
- [ ] Поиск совмещается с фильтрами, сортировкой, категорией и пагинацией;
      чип «Поиск: …» и «Сбросить фильтры» снимают запрос; при пустом результате
      показано пустое состояние
- [ ] Строка `<script>` в запросе выводится как текст (в заголовке, чипе и поле)
- [ ] Кнопка «Сравнить» на карточке в каталоге, на главной и в карточке товара
      добавляет товар; повторное нажатие убирает; счётчик в шапке меняется
- [ ] Пятый товар не добавляется — flash-сообщение о лимите в 4 товара
- [ ] `/compare` показывает таблицу с отличиями, «Показать только отличия»
      скрывает одинаковые строки, удаление и «Очистить сравнение» работают;
      пустой список — пустое состояние со ссылкой в каталог
- [ ] Снятый с публикации товар пропадает из `/compare` без ошибок
- [ ] POST без CSRF-токена и с несуществующим `product_id` отклоняется
- [ ] Шапка, `/catalog` с поиском, `/product/{slug}` и `/compare` корректны
      на 375 / 768 / 1280 / 1440 px и в тёмной теме, без JS-ошибок в консоли
      (проверено Playwright), прошли `design-slop`
- [ ] В `features.md` отмечены `[x]` «Поиск по каталогу» и «Сравнение товаров
      по характеристикам»
