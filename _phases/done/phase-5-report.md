# Phase 5 — Планировщик экипировки (MVP)

**Дата:** 2026-12-17

---

## Что сделано

- Создана и применена миграция `database/migrations/2026_12_17_160000_create_planner_rules.sql` с таблицей `planner_rules` (`ON DELETE CASCADE` на `categories.id`, `CHECK`-ограничения на `trip_type` и `season`, `UNIQUE (category_id, trip_type, season)`, индексы `idx_planner_rules_trip_season` и `idx_planner_rules_category`); перевыгружен дамп `database/schema.sql`.
- В `config/catalog.php` добавлены справочники и границы планировщика (`PLANNER_EXPERIENCE`, `PLANNER_PEOPLE`, границы и значения по умолчанию `duration` 2–14 и `budget` 30 000–150 000 с шагом 5 000).
- Реализованы модель `app/models/planner.php` (CRUD правил, проверка дублей, `getRequiredCategories()`, `getPlannerCandidates()` с приоритетом `is_featured DESC, price ASC, id ASC`), валидатор `app/validators/PlannerRuleValidator.php` и раздел админки `/admin/planner` (`app/controllers/admin/planner/{index,list,delete}.php`, `templates/admin/pages/planner/list.tpl`) с матрицей «тип путешествия × сезон», массовым добавлением на несколько сезонов, защитой от дублей («Правило уже есть») и пунктом «Планировщик» в `templates/admin/components/admin-sidebar.tpl`.
- Реализован публичный планировщик `/planner` (`config/routes.php`, сервис `app/services/planner.php`, контроллер `app/controllers/planner/view.php`, шаблон `templates/pages/planner/view.tpl` по прототипу `prototypes/planner.html`): нормализация GET-параметров, автоподбор по правилам, сводка стоимости/веса/бюджета, предупреждения о недостающих категориях и превышении бюджета, слот отсутствующей категории со ссылкой в каталог, пустое состояние при отсутствии правил, отметка «Уже есть» и модальное окно замены `#alt-picker-modal` по серверным `<template>`.
- Реализовано массовое добавление комплекта в корзину `POST /cart/add-kit` (`app/controllers/cart/add-kit.php`, подключено в `app/controllers/cart/index.php`) с CSRF-проверкой, фильтрацией ID через `getPublishedProductsByIds()`, расчётом цен только из БД и безопасным возвратом на `/planner` с сохранёнными параметрами при пустом наборе.
- Адаптирован `assets/js/modules/gear-planner.js` (пересчёт суммы/веса/бюджета, «Уже есть», подстановка альтернатив из `<template>`, синхронизация скрытых `product_id[]`), добавлены входы в шапке и мобильном меню (`templates/partials/header.tpl`) и плашка `.catalog-planner-cta` в каталоге (`templates/pages/catalog/list.tpl`), внесены точечные стили в `assets/css/sections/planner.css`.
- По запросу разработчика добавлен идемпотентный демо-сид `database/seeds/demo-planner.php` и блок `seedDemoPlanner()` в `bin/seed.php` (разметка всех 30 товаров и 82 правила `planner_rules` для всех 16 сочетаний «тип × сезон» под разный бюджет).
- Обновлена документация: `.docs/app/database-schema.md`, `.docs/product/logic/planner.md` (+ строка в `CLAUDE.md`), `.docs/product/logic/cart-checkout.md`, `.docs/product/prototype-map.md`, `.docs/design/system/design-system.md` и `.docs/product/features.md`.

---

## Кратко

На сайте NORDWAY заработал ключевой сценарий — умный планировщик экипировки на `/planner` со входами из навигации («Экипировка») и каталога. Покупатель задаёт тип похода, сезон, опыт, длительность, число участников и бюджет, получает готовый комплект с итоговой стоимостью и весом, видит предупреждения о превышении бюджета или нехватке товаров в обязательных категориях, может отметить уже имеющееся снаряжение (убрав его из суммы, но оставив в весе), заменить любую позицию на альтернативу той же категории и отправить весь комплект в корзину одним нажатием. Администратор управляет обязательными категориями для каждого типа похода и сезона в матрице `/admin/planner`, а демо-сид сразу наполняет все 16 сочетаний готовыми комплектами в диапазоне от бюджетных автопутешествий до зимних горных экспедиций.

---

## Описание проблемы

До этой фазы на сайте отсутствовал планировщик экипировки: не было таблицы правил обязательных категорий, интерфейса их настройки в админке, маршрута `/planner`, алгоритма подбора комплекта с контролем веса и бюджета, окна замены позиций и массового добавления комплекта в корзину (`POST /cart/add-kit`). Ссылка «Экипировка» в навигации и плашка `.catalog-planner-cta` в каталоге были скрыты, а у большинства демо-товаров не были проставлены сезонность и назначение.

---

## Схема решения

Реализация выполнена последовательно в два таска с проверкой каждого в реальном браузере (Playwright) на разрешениях 375 / 768 / 1280 / 1440 px и в тёмной теме, а также с проходом по `frontend-design` и `design-slop` (включая расчёт WCAG-контраста всех пар цветов в обеих темах — минимум `4.79:1`):

1. **Правила подбора и админка (Таск 1).** Миграция `2026_12_17_160000_create_planner_rules.sql` создала таблицу `planner_rules` с внешним ключом `ON DELETE CASCADE` на `categories(id)` и ограничением уникальности `(category_id, trip_type, season)`. Справочники `PLANNER_EXPERIENCE`, `PLANNER_PEOPLE` и границы параметров добавлены в `config/catalog.php`, вся работа с SQL вынесена в `app/models/planner.php`, проверка входных данных и дублей — в `app/validators/PlannerRuleValidator.php`. В `/admin/planner` реализована матрица `PRODUCT_PURPOSES × PRODUCT_SEASONS` с тегами обязательных категорий, формой добавления на один или несколько сезонов и удалением по `POST /admin/planner/delete` (CSRF + PRG).
2. **Публичный планировщик и комплект в корзину (Таск 2).** Сервис `app/services/planner.php` (без SQL) нормализует GET-параметры по белым спискам и границам, подбирает основной товар и до 6 альтернатив на каждую обязательную категорию, рассчитывает начальные итоги, чипы и ссылки в каталог. Шаблон `templates/pages/planner/view.tpl` повторяет структуру и BEM-классы `prototypes/planner.html` без блоков, вынесенных за рамки фазы (`.kit-checklist`, `.kit-config__breakdown`, «Сохранить проект»); альтернативы каждого слота рендерятся сервером в `<template data-slot-alternatives="…">`. Модуль `assets/js/modules/gear-planner.js` очищен от демо-данных и клиентского подбора: он пересчитывает сумму, вес и статус бюджета при «Уже есть» и замене, наполняет `#alt-picker-modal` кандидатами текущей категории (исключая уже выбранный товар) и синхронизирует скрытые `product_id[]` формы `POST /cart/add-kit`. Контроллер `app/controllers/cart/add-kit.php` проверяет CSRF и фильтрует ID через `getPublishedProductsByIds()`, полностью игнорируя клиентские цены.

**Отклонения от плана и правки по ходу проверки:**
- **Приведение ключей `PLANNER_PEOPLE` в `templates/pages/planner/view.tpl`.** При браузерной проверке отправки GET-формы обнаружилось, что PHP привёл строковые ключи `'1'` и `'2'` в `PLANNER_PEOPLE` к `int`, из-за чего строгое сравнение `$params['people'] === $peopleKey` не отмечало радиокнопку по умолчанию и параметр `people` не попадал в URL. Исправлено явным сравнением `(string)$params['people'] === (string)$peopleKey` и перепроверено в Playwright.
- **Демо-сид планировщика (`database/seeds/demo-planner.php`, `bin/seed.php`).** По дополнительному запросу разработчика после проверки фазы добавлен идемпотентный сид `seedDemoPlanner()`: все 30 демо-товаров размечены по сезонам и назначениям, а матрица `planner_rules` заполнена 82 правилами на все 16 сочетаний (от ~31 тыс. ₽ в базе для летнего автопутешествия и 75 450 ₽ для дефолтного летнего треккинга до ~109 тыс. ₽ в базе и ~163 тыс. ₽ с премиум-заменами для зимних походов; в каждом слоте от 2 до 5 альтернатив).
- **Обновление `.docs/design/system/design-system.md`.** Файл дополнен описанием новых классов в `assets/css/sections/planner.css` (матрица админки `.planner-matrix`, `.planner-rule-tag` и статусы/ссылки конфигуратора комплекта) по правилу ведения дизайн-системы.

---

## Затронутые файлы

| Файл | Изменение |
|------|-----------|
| `database/migrations/2026_12_17_160000_create_planner_rules.sql` | Создан — миграция таблицы `planner_rules` с `UNIQUE` и индексами |
| `database/schema.sql` | Изменён — перевыгружен дамп схемы через `php bin/dump-schema.php` |
| `database/seeds/demo-planner.php` | Создан — демо-признаки 30 товаров и 82 правила планировщика под разный бюджет |
| `bin/seed.php` | Изменён — добавлен идемпотентный блок `seedDemoPlanner()` |
| `config/catalog.php` | Изменён — добавлены `PLANNER_EXPERIENCE`, `PLANNER_PEOPLE`, границы и дефолты `duration`/`budget` |
| `config/routes.php` | Изменён — подключён публичный маршрут `planner` |
| `app/models/planner.php` | Создан — CRUD правил, `getRequiredCategories()`, `getPlannerCandidates()` |
| `app/validators/PlannerRuleValidator.php` | Создан — валидация правила планировщика и проверка дублей |
| `app/services/planner.php` | Создан — нормализация параметров, подбор комплекта, расчёт итогов и чипов |
| `app/controllers/admin/index.php` | Изменён — подключён раздел `planner` |
| `app/controllers/admin/planner/index.php` | Создан — под-роутер `/admin/planner` |
| `app/controllers/admin/planner/list.php` | Создан — вывод матрицы правил и POST-добавление на один/несколько сезонов |
| `app/controllers/admin/planner/delete.php` | Создан — POST-удаление правила с CSRF и PRG |
| `app/controllers/planner/view.php` | Создан — публичный контроллер `/planner` |
| `app/controllers/cart/index.php` | Изменён — подключено действие `add-kit` |
| `app/controllers/cart/add-kit.php` | Создан — POST-добавление комплекта в корзину с проверкой опубликованных товаров из БД |
| `templates/admin/pages/planner/list.tpl` | Создан — матрица правил и форма добавления в админке |
| `templates/admin/components/admin-sidebar.tpl` | Изменён — добавлен пункт «Планировщик» в группу «Магазин» |
| `templates/pages/planner/view.tpl` | Создан — страница планировщика и модальное окно `#alt-picker-modal` |
| `templates/partials/header.tpl` | Изменён — добавлена ссылка «Экипировка» в шапке и мобильном меню |
| `templates/pages/catalog/list.tpl` | Изменён — возвращена плашка `.catalog-planner-cta` со ссылкой на `/planner` |
| `assets/js/modules/gear-planner.js` | Изменён — переведён на серверные данные: пересчёт, «Уже есть», замена из `<template>`, синхронизация `product_id[]` |
| `assets/css/sections/planner.css` | Изменён — стили матрицы `/admin/planner` и точечные правки для `/planner` |
| `.docs/app/database-schema.md` | Изменён — описана таблица `planner_rules`, её связь и сид `demo-planner.php` |
| `.docs/product/logic/planner.md` | Создан — бизнес-логика планировщика, правил админки и добавления комплекта |
| `CLAUDE.md` | Изменён — добавлена строка `.docs/product/logic/planner.md` в таблицу «Бизнес-логика» |
| `.docs/product/logic/cart-checkout.md` | Изменён — добавлен маршрут и сценарий `POST /cart/add-kit` |
| `.docs/product/prototype-map.md` | Изменён — зафиксированы отличия реализации `/planner`, `.catalog-planner-cta` и `gear-planner.js` |
| `.docs/design/system/design-system.md` | Изменён — отражены правки в `assets/css/sections/planner.css` |
| `.docs/product/features.md` | Изменён — отмечены готовые фичи планировщика (*Phase 5*) и дополнена частичная отметка настройки в админке |

---

## Acceptance criteria

- [x] `php migrate.php` применяет миграцию без ошибок; `database/schema.sql` и `.docs/app/database-schema.md` описывают `planner_rules`
- [x] В `/admin/planner` можно добавить правило (в т.ч. на несколько сезонов сразу) и удалить его; повтор существующего правила даёт понятную ошибку формы; правила видны сгруппированными по типу и сезону
- [x] Удаление категории удаляет её правила (каскад)
- [x] `/planner` без параметров открывается с параметрами по умолчанию и подобранным комплектом; ссылка «Экипировка» в шапке и плашка в каталоге ведут сюда
- [x] Смена типа путешествия или сезона и «Пересчитать комплект» меняют состав комплекта согласно правилам; URL с параметрами открывает тот же комплект в новой вкладке
- [x] В комплект попадают только опубликованные товары с подходящими сезоном и назначением; хит продаж выбирается раньше более дешёвого не-хита
- [x] Для обязательной категории без подходящих товаров показаны слот и предупреждение, ссылка ведёт в каталог категории с фильтрами
- [x] Для сочетания без правил показано пустое состояние со ссылкой в каталог
- [x] Сумма и вес в сводке совпадают с суммой позиций; «Уже есть» убирает цену из суммы, вес оставляет; при сумме выше бюджета — ошибка и статус «Сверх бюджета», при снижении — исчезают
- [x] «Заменить» показывает альтернативы той же категории; после выбора позиция, сумма и вес обновляются
- [x] «Добавить комплект в корзину» кладёт в корзину текущие позиции (с учётом замен) без отмеченных «Уже есть», счётчик в шапке растёт; подделанный или неопубликованный `product_id[]` не попадает в корзину; запрос без CSRF отклоняется
- [x] Подделанные GET-параметры (`trip_type=foo`, `budget=-1`, `duration=99`) не ломают страницу и заменяются значениями по умолчанию / границами
- [x] Страница корректна на 375 / 768 / 1280 / 1440 px и в тёмной теме, модальное окно закрывается по Escape и подложке, в консоли нет JS-ошибок (проверено Playwright), прошла `design-slop`
- [x] `.docs/product/logic/planner.md` создан и добавлен в `CLAUDE.md`; `cart-checkout.md`, `prototype-map.md` обновлены
