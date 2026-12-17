# Phase 5 — Планировщик экипировки (MVP)

## Цель

Покупатель на `/planner` задаёт параметры путешествия и получает готовый
комплект с итоговой стоимостью и весом, предупреждениями о недостающих
обязательных категориях и превышении бюджета, может заменить позицию,
отметить «Уже есть» и положить весь комплект в корзину одним действием,
а администратор задаёт, какие категории обязательны для какого типа
путешествия и сезона.

**Зависимость:** фаза выполняется после Phase 4 — подбор опирается
на `product_seasons`, `product_purposes` и справочники `config/catalog.php`.

## Порядок реализации

- **Таск 1 — Правила подбора: данные и админка:** миграция `planner_rules`;
  модель `app/models/planner.php` (CRUD правил, выборка обязательных
  категорий по типу и сезону, выборка кандидатов по категории/сезону/
  назначению); валидатор правила; раздел `/admin/planner` — список правил
  с группировкой по типу путешествия и сезону, добавление, удаление;
  пункт в сайдбаре админки.
- **Таск 2 — Страница планировщика и комплект в корзину:** контроллер
  `/planner` (разбор GET-параметров, подбор комплекта через сервис
  `app/services/planner.php`), шаблон по прототипу `prototypes/planner.html`,
  окно замены, «Уже есть», сводка и предупреждения; POST `/cart/add-kit`;
  ссылки «Экипировка» в шапке/мобильном меню и плашка `.catalog-planner-cta`
  в каталоге. Вёрстка — через `frontend-design`, финальная проверка — `design-slop`.

## Публичная часть

| Маршрут | Описание |
| ------- | -------- |
| `/planner` | Форма параметров путешествия + подобранный комплект |
| `/cart/add-kit` | POST: добавляет позиции комплекта в корзину, редирект на `/cart` |

**GET-параметры `/planner`** (все необязательные; без параметров —
значения по умолчанию из прототипа):

| Параметр | Значения | По умолчанию |
| -------- | -------- | ------------ |
| `trip_type` | `trekking`, `camping`, `mountain`, `roadtrip` (= `PRODUCT_PURPOSES`) | `trekking` |
| `season` | `spring`, `summer`, `autumn`, `winter` (= `PRODUCT_SEASONS`) | `summer` |
| `experience` | `beginner`, `amateur`, `pro` | `amateur` |
| `duration` | 2–14 | 7 |
| `people` | `1`, `2`, `3-4`, `5+` | `2` |
| `budget` | 30 000–150 000, шаг 5 000 | 80 000 |

Неизвестные значения заменяются значениями по умолчанию (белый список),
числа зажимаются в диапазон.

**Алгоритм подбора** (`app/services/planner.php`, без SQL — данные из модели):

1. Обязательные категории = правила `planner_rules` для пары
   (`trip_type`, `season`), порядок — `categories.sort_order, name`.
2. Кандидаты категории = опубликованные товары этой категории, у которых
   есть сезон `season` **и** назначение `trip_type`.
3. Позиция комплекта = первый кандидат по порядку: `is_featured DESC`,
   `price ASC`, `id ASC`. Остальные кандидаты (до 6) — альтернативы
   для окна «Заменить».
4. Категория без кандидатов → слот «нет подходящего товара»
   (`.kit-config__item--missing`) и предупреждение `.alert--warning`
   со списком таких категорий. Кнопка в слоте ведёт в каталог категории
   с фильтрами `season[]` и `purpose[]` (вместо `[data-kit-add-missing]`).
5. Нет правил для пары → пустое состояние «Для этого сочетания пока нет
   рекомендаций» со ссылкой в каталог.

`experience`, `duration`, `people` отображаются в чипах параметров
и заголовке комплекта, но на подбор не влияют.

**Сводка комплекта** (`.kit-config__summary`): стоимость к покупке,
общий вес, статус бюджета. Сервер считает начальные значения; клиент
(`gear-planner.js`) пересчитывает при «Уже есть» и замене:

- «Уже есть» (`[data-owned-toggle]`) — исключает цену из суммы покупки,
  вес остаётся;
- сумма к покупке > `budget` → `.alert--error` «Комплект превышает бюджет
  на N ₽» и статус «Сверх бюджета»;
- замена (`#alt-picker-modal`, `.alt-picker-list`) — альтернативы
  выводятся сервером в разметку (`<template>` или скрытый список
  на позицию), JS подменяет фото, название, характеристики, цену, вес,
  ссылку и `product_id` позиции.

**Добавление в корзину:** футер `.kit-config__footer` — `<form method="post"
action="/cart/add-kit">` с `csrfField()` и скрытыми `product_id[]` текущих
позиций без «Уже есть» (JS поддерживает набор актуальным, счётчик в кнопке
«Добавить комплект в корзину (N)»). Контроллер: `verifyCsrfToken()`,
каждый id — `(int)`, проверка через `getPublishedProductsByIds()`,
несуществующие/неопубликованные отбрасываются, каждому — `addCartItem($id, 1)`,
flash «Добавлено в корзину: N товаров», редирект на `/cart`. Пустой
набор — flash-ошибка и возврат на `/planner` с теми же параметрами
(через `resolveCartReturnPath()` из Phase 4).

**Входы в планировщик:** ссылка «Экипировка» в `.store-header__nav`
и `.mobile-nav` (с `aria-current` на `/planner`), плашка
`.catalog-planner-cta` в каталоге (в Phase 4 скрыта) — ведёт на `/planner`.

## Админка

| Маршрут | Описание |
| ------- | -------- |
| `/admin/planner` | Правила подбора: матрица по типам путешествия и сезонам, в каждой ячейке — обязательные категории; форма добавления правила (категория, тип, сезон; можно отметить несколько сезонов сразу) |
| `/admin/planner/delete` | POST: удаление правила по id |

Добавление — POST на `/admin/planner` (PRG, CSRF), дубль тройки —
ошибка валидации «Правило уже есть», не исключение БД. Пункт
«Планировщик» в `admin-sidebar.tpl` в группе каталога.

## База данных

| Таблица | Поля |
| ------- | ---- |
| `planner_rules` | `id` INTEGER PK, `category_id` (FK → `categories.id`, `ON DELETE CASCADE`), `trip_type` (TEXT, `CHECK IN ('trekking','camping','mountain','roadtrip')`), `season` (TEXT, `CHECK IN ('spring','summer','autumn','winter')`), `created_at`; `UNIQUE (category_id, trip_type, season)`; индекс (`trip_type`, `season`) |

Миграция: `database/migrations/YYYY_MM_DD_HHMMSS_create_planner_rules.sql`.
После применения — `php bin/dump-schema.php` и обновление
`.docs/app/database-schema.md`.

## Прототипы

Источник — `.docs/product/prototype-map.md`.

**Страницы:**

- `prototypes/planner.html` → маршрут `/planner` — ключевой сценарий
  «Собери своё приключение»: подбор комплекта под параметры маршрута
  с расчётом веса, бюджета и проверкой обязательных категорий
  - блоки: `.planner-header`, `.planner-workspace`, `.planner-sidebar-col`,
    `.planner-form` (`[data-planner-form]`, `.planner-form__cover--photo`,
    `.planner-pill`, `.control`, `.range-field` / `.range-slider`
    с `[data-planner-duration]`, `[data-planner-budget]`),
    `.planner-main-col`, `.kit-config` (`[data-kit-params-chips]`,
    `[data-kit-missing-alert]`, `[data-kit-budget-alert]`,
    `.kit-config__summary`, `.kit-config__group`, `.kit-config__item--media`,
    `[data-owned-toggle]`, `[data-replace-trigger]`,
    `.kit-config__item--missing`, `.kit-config__footer`),
    `#alt-picker-modal` (`.modal`, `.alt-picker-list`, `.alt-picker-item`)
  - отличия от прототипа: форма отправляется GET-запросом (кнопка
    «Пересчитать комплект» — submit), группы `.kit-config__group` — по
    категориям из правил, а не фиксированные; блоки чек-листа
    (`.kit-checklist`) и разбивки веса (`.kit-config__breakdown`,
    `.kit-config__legend`) не выводятся; кнопка «Сохранить проект»
    не выводится
  - переходы: → `/` (логотип, крошки, подвал); → `/catalog` (навигация,
    подвал, слот недостающей категории); → `/product/{slug}` (название
    позиции комплекта); → `/cart` (после «Добавить комплект в корзину»)

- Админка `/admin/planner` — **прототипа нет**. Вёрстка по дизайн-системе
  админки: `.admin-shell`, `.admin-page-head`, `.admin-panel`,
  `.admin-form-layout`, `.table` / `.admin-orders-table`, `.badge`,
  `.check-group`; образец — существующие разделы `templates/admin/pages/categories/`.

**Компоненты:** все есть в `assets/css/` — `sections/planner.css`
(`.planner-*`, `.kit-config*`, `.alt-picker-*`), `blocks/app-components.css`,
`blocks/modal.css`, `blocks/alert.css`, `blocks/input.css` (`.range-slider`),
`blocks/admin-shell.css`, `blocks/table.css`, `blocks/check-group.css`.
Новых CSS-файлов не требуется.

**JS-модули:** `assets/js/modules/gear-planner.js` (адаптировать: убрать
демо-данные и клиентский подбор, оставить пересчёт суммы/веса, «Уже есть»,
замену по серверным альтернативам, синхронизацию `product_id[]` формы;
чек-лист, печать и «Скопировать ссылку» — не инициализируются без своих
элементов), `assets/js/modules/modal.js`, `assets/js/modules/ui-controls.js`
(`initRangeOutputs`), `assets/js/modules/notify.js`.

Вёрстку, CSS-классы и структуру разметки брать из прототипов напрямую.
Если прототипа нет — придерживаться дизайн-системы (`prototypes/ui/` — `ui.html`,
`general.html`, `app-components.html`).

## Файлы для создания

**Таск 1**

- [ ] `database/migrations/YYYY_MM_DD_HHMMSS_create_planner_rules.sql`
- [ ] `database/schema.sql` — перевыгрузить через `php bin/dump-schema.php`
- [ ] `config/catalog.php` — добавить `PLANNER_EXPERIENCE`, `PLANNER_PEOPLE`,
      границы `duration` и `budget`
- [ ] `app/models/planner.php` — `getAllPlannerRules()`, `createPlannerRule()`,
      `deletePlannerRule()`, `getPlannerRuleById()`, `isPlannerRuleTaken()`,
      `getRequiredCategories(string $tripType, string $season)`,
      `getPlannerCandidates(int $categoryId, string $season, string $tripType, int $limit)`
- [ ] `app/validators/PlannerRuleValidator.php`
- [ ] `app/controllers/admin/planner/index.php`, `list.php`, `delete.php`
- [ ] `app/controllers/admin/index.php` — подключить раздел `planner`
- [ ] `templates/admin/pages/planner/list.tpl`
- [ ] `templates/admin/components/admin-sidebar.tpl` — пункт «Планировщик»

**Таск 2**

- [ ] `config/routes.php` — маршрут `planner`
- [ ] `app/services/planner.php` — нормализация параметров, подбор комплекта,
      итоги, чипы параметров
- [ ] `app/controllers/planner/view.php`
- [ ] `templates/pages/planner/view.tpl`
- [ ] `app/controllers/cart/add-kit.php`, `app/controllers/cart/index.php` — действие `add-kit`
- [ ] `assets/js/modules/gear-planner.js` — адаптация под серверные данные
- [ ] `templates/partials/header.tpl` — ссылка «Экипировка» в навигации и мобильном меню
- [ ] `templates/pages/catalog/list.tpl` — плашка `.catalog-planner-cta`
- [ ] `assets/css/sections/planner.css` — только точечные правки при необходимости

**Документация (в том же таске, где меняется код)**

- [ ] `.docs/app/database-schema.md` — таблица `planner_rules`
- [ ] `.docs/product/logic/planner.md` — новый файл: сценарий подбора,
      правила, ветки (нет правил, нет кандидатов, сверх бюджета), добавление
      в корзину; строка в таблице «Бизнес-логика» `CLAUDE.md`
- [ ] `.docs/product/logic/cart-checkout.md` — добавление комплекта
- [ ] `.docs/product/prototype-map.md` — отличия реализации планировщика от прототипа

## Что НЕ входит в фазу

- Влияние опыта, длительности и числа людей на подбор (количество, тёплые
  вещи и т.п.)
- Распределение бюджета между позициями и подбор «в пределах бюджета» —
  бюджет только проверяется
- Сохранённые проекты путешествий (нужен личный кабинет), кнопка «Сохранить проект»
- Чек-лист готовности (`.kit-checklist`), печать / PDF, «Скопировать ссылку»
- Визуальная разбивка веса и бюджета по категориям (`.kit-config__breakdown`)
- Добавление необязательных позиций в комплект вручную
- Виджет быстрого старта на главной (`.planner-widget`), ссылки
  «Собрать комплект на базе…» в карточке товара
- Готовые экспертные комплекты и скидка на полный комплект
- Импорт/экспорт и массовое редактирование правил

## Важные правила

- Следовать `.docs/app/architecture-rules.md` и `.docs/app/ARCHITECTURE.md`
- Следовать `.docs/specs/` для PHP, JS, CSS, HTML
- SQL только в models; сервис подбора не пишет SQL, контроллеры не считают итоги
- Значения `trip_type`/`season` — только из справочников `config/catalog.php`
  (те же, что в Phase 4), без дублирования списков в коде и шаблонах
- Цена и состав комплекта при добавлении в корзину — только из БД,
  не из скрытых полей с ценой
- Весь вывод через `e()`, числа — `(int)`, цены — `formatPrice()`
- POST — только с CSRF и PRG; защищённые роуты — `requireAdmin()` (уже в под-роутере)
- Схема — только миграцией; применённые миграции не редактировать
- Шаблоны админки — только в `templates/admin/{pages,components,partials}/`,
  публичные — в `templates/{pages,components,partials}/`. Не смешивать.
- Не трогать файлы вне раздела «Файлы для создания»

## Definition of Done

- [ ] `php migrate.php` применяет миграцию без ошибок; `database/schema.sql`
      и `.docs/app/database-schema.md` описывают `planner_rules`
- [ ] В `/admin/planner` можно добавить правило (в т.ч. на несколько сезонов
      сразу) и удалить его; повтор существующего правила даёт понятную ошибку
      формы; правила видны сгруппированными по типу и сезону
- [ ] Удаление категории удаляет её правила (каскад)
- [ ] `/planner` без параметров открывается с параметрами по умолчанию
      и подобранным комплектом; ссылка «Экипировка» в шапке и плашка
      в каталоге ведут сюда
- [ ] Смена типа путешествия или сезона и «Пересчитать комплект» меняют
      состав комплекта согласно правилам; URL с параметрами открывает
      тот же комплект в новой вкладке
- [ ] В комплект попадают только опубликованные товары с подходящими
      сезоном и назначением; хит продаж выбирается раньше более дешёвого не-хита
- [ ] Для обязательной категории без подходящих товаров показаны слот
      и предупреждение, ссылка ведёт в каталог категории с фильтрами
- [ ] Для сочетания без правил показано пустое состояние со ссылкой в каталог
- [ ] Сумма и вес в сводке совпадают с суммой позиций; «Уже есть» убирает
      цену из суммы, вес оставляет; при сумме выше бюджета — ошибка
      и статус «Сверх бюджета», при снижении — исчезают
- [ ] «Заменить» показывает альтернативы той же категории; после выбора
      позиция, сумма и вес обновляются
- [ ] «Добавить комплект в корзину» кладёт в корзину текущие позиции
      (с учётом замен) без отмеченных «Уже есть», счётчик в шапке растёт;
      подделанный или неопубликованный `product_id[]` не попадает в корзину;
      запрос без CSRF отклоняется
- [ ] Подделанные GET-параметры (`trip_type=foo`, `budget=-1`, `duration=99`)
      не ломают страницу и заменяются значениями по умолчанию / границами
- [ ] Страница корректна на 375 / 768 / 1280 / 1440 px и в тёмной теме,
      модальное окно закрывается по Escape и подложке, в консоли нет JS-ошибок
      (проверено Playwright), прошла `design-slop`
- [ ] `.docs/product/logic/planner.md` создан и добавлен в `CLAUDE.md`;
      `cart-checkout.md`, `prototype-map.md` обновлены
