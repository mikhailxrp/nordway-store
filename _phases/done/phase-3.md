# Phase 3 — Главная страница-витрина

## Цель

Покупатель на главной сразу понимает специализацию магазина и переходит
в нужную категорию или к товару из хитов продаж, а администратор сам
управляет обложками категорий и отметкой «Хит продаж».

## Порядок реализации

- **Таск 1 — Данные и админка:** миграция (`categories.image_file_id`,
  `products.is_featured` + индекс); строка обложки категории
  в `FILE_REFERENCES`; модели категорий и товаров (сохранение новых полей,
  выборка категорий для главной с обложками, выборка хитов с запасным
  вариантом «новые опубликованные»); загрузка/замена/удаление обложки
  в форме категории через `storeUploadedImage()`; чекбокс «Хит продаж»
  в форме товара и бейдж «Хит» в списке товаров админки.
- **Таск 2 — Главная страница:** контроллер `home.php` и шаблон
  `pages/home.tpl` по прототипу `prototypes/home.html`: Hero-слайдер,
  категории, сценарии, хиты продаж. Лента блога с главной убирается.
  Вёрстка — через `frontend-design`, финальная проверка — `design-slop`.

## Публичная часть

| Маршрут | Описание |
| ------- | -------- |
| `/` | Главная-витрина: Hero-слайдер, «Всё, что нужно в пути» (категории), «Куда отправимся?» (сценарии), «Готовы к испытаниям» (хиты продаж) |

**Hero** (`.home-hero`, `[data-hero-slider]`): 3 статичных слайда
из `assets/img/home/` (`hero-main.webp`, `hero-camp.webp`, `hero-trail.webp`),
`<h1>`, лид, кнопка «Выбрать снаряжение» → `/catalog`. Вторая кнопка
прототипа «Собрать экипировку» ведёт в планировщик, которого ещё нет,
поэтому в этой фазе её не выводим — она вернётся вместе с планировщиком.

**Категории** (`.home-categories`, `.category-card`): из базы, по `sort_order`,
до 6 штук, ссылка на `/catalog/{slug}`. Обложка — загруженная в админке
(версия `card` через `responsive-image.tpl`); если не загружена —
нейтральная заглушка из дизайн-системы, без подстановки чужих фото.
Нет ни одной категории — секция не выводится.

**Сценарии** (`.home-activities`, `.activity-card`): 4 статичные карточки
(Треккинг, Кемпинг, Горные походы, Автопутешествия) с фото
`assets/img/home/activity-*.webp`. Пока нет планировщика — ведут в `/catalog`.

**Хиты продаж** (`.products-grid`, компонент `templates/components/product-card.tpl`):
до 4 опубликованных товаров с `is_featured = 1`, свежие первыми; если таких
нет — 4 последних опубликованных. Кнопка «В корзину» работает как в каталоге
(POST `/cart/add`). Ссылка «Все бестселлеры» / «Весь каталог» → `/catalog`.
Нет опубликованных товаров — секция не выводится.

## Админка

| Маршрут | Описание |
| ------- | -------- |
| `/admin/categories/create`, `/admin/categories/{id}/edit` | Поле «Обложка»: загрузка (JPG/PNG/WebP → WebP, версии 1x/2x), превью текущей, замена, удаление |
| `/admin/categories` | В списке — миниатюра обложки (если есть) |
| `/admin/products/create`, `/admin/products/{id}/edit` | Чекбокс «Хит продаж» (`is_featured`) |
| `/admin/products` | Бейдж `.badge--hit` «Хит» у отмеченных товаров |

Загрузка обложки — только через `storeUploadedImage()`, по образцу обложки
записи блога (`app/controllers/admin/blog/`). При удалении категории файл
обложки не теряется из учёта: колонка описана в `FILE_REFERENCES`
(`config/files.php`, `edit` → `admin/categories/{id}/edit`).

## База данных

| Таблица | Изменения |
| ------- | --------- |
| categories | + `image_file_id INTEGER REFERENCES files(id) ON DELETE SET NULL` |
| products | + `is_featured INTEGER NOT NULL DEFAULT 0 CHECK (is_featured IN (0, 1))`, индекс `(is_featured, is_published)` |

Одна миграция `database/migrations/YYYY_MM_DD_HHMMSS_home_showcase.sql`,
применить `php migrate.php`, затем `php bin/dump-schema.php`.

## Прототипы

Источник — `.docs/product/prototype-map.md`.

**Страницы:**

- `prototypes/home.html` → маршрут `/` — витрина магазина, точки входа в каталог и карточку товара
  - блоки: `.home-hero` (`[data-hero-slider]`, `.home-hero__dots`), `.home-categories` + `.category-card`,
    `.home-activities` + `.activity-card` + `.btn--circle-arrow`, `.products-grid` + `.product-card`
  - переходы: → `/catalog` и `/catalog/{slug}` (есть); → `/product/{slug}` (есть);
    → `planner.html` (**нет в фазе** — сценарии и CTA ведут в `/catalog`);
    → якоря `#journal`, `#expert-kits` (**нет в фазе** — не выводятся)
  - НЕ переносить в этой фазе: `.planner-widget`, `.home-kits`, `.home-journal`, `.newsletter-strip`
- `prototypes/admin/product-form.html` → `/admin/products/.../edit` — чекбокс/тумблер «Хит продаж»
  по разметке контролов формы (`.control` или `.toggle`)
- `prototypes/admin/products.html` → `/admin/products` — бейдж `.badge--hit` в строке товара

Обложка категории в админке — прототипа нет: брать разметку поля
изображения из формы записи блога (`templates/admin/pages/blog/form.tpl`,
блок `.image-field`).

**Компоненты** (все уже есть в `assets/css/`, переписывать не нужно):
`blocks/card.css` (`.category-card`, `.activity-card`, `.product-card`),
`blocks/button.css` (`.btn--circle-arrow`), `blocks/badge.css` (`.badge--hit`),
`blocks/image-field.css`, `sections/home.css`, `sections/hero.css`.

**JS-модули** (уже есть и подключены в `assets/js/main.js`):
`hero-slider.js` (`initHeroSlider`), `store-actions.js`, `store-nav.js`.

**Изображения:** `assets/img/home/` — `hero-*.webp`, `activity-*.webp` (уже на месте).

Вёрстку, CSS-классы и структуру разметки брать из прототипов напрямую.
Если прототипа нет — придерживаться дизайн-системы (`prototypes/ui/` — `ui.html`,
`general.html`, `app-components.html`).

## Файлы для создания

- [ ] `database/migrations/YYYY_MM_DD_HHMMSS_home_showcase.sql`
- [ ] `database/schema.sql` — перевыгрузить через `php bin/dump-schema.php`
- [ ] `config/files.php` — строка `categories.image_file_id` в `FILE_REFERENCES`
- [ ] `app/models/categories.php` — `image_file_id` в create/update, выборка для главной с вариантами обложки
- [ ] `app/models/products.php` — `is_featured` в create/update, `getFeaturedProducts(int $limit)` с запасным вариантом
- [ ] `app/validators/ProductValidator.php` — `is_featured` (0/1)
- [ ] `app/controllers/admin/categories/create.php`, `edit.php` — загрузка, замена, удаление обложки
- [ ] `app/controllers/admin/categories/delete.php` — согласовать с учётом файла обложки
- [ ] `app/controllers/admin/products/create.php`, `edit.php` — поле `is_featured`
- [ ] `templates/admin/pages/categories/form.tpl` — поле обложки (`enctype="multipart/form-data"`)
- [ ] `templates/admin/pages/categories/list.tpl` — миниатюра обложки
- [ ] `templates/admin/pages/products/form.tpl` — чекбокс «Хит продаж»
- [ ] `templates/admin/pages/products/list.tpl` — бейдж «Хит»
- [ ] `app/controllers/home.php` — категории и хиты вместо записей блога
- [ ] `templates/pages/home.tpl` — разметка из `prototypes/home.html`

## Что НЕ входит в фазу

- Виджет быстрого старта планировщика, готовые комплекты, журнал,
  подписка на рассылку — нет страниц и данных (планировщик — следующая фаза)
- Управление слайдами Hero из админки — слайды статичные
- Поиск в шапке, избранное, сравнение, рейтинг на карточках
- Удаление референсного модуля `blog` — он остаётся на `/blog`, только уходит с главной
- Сортировка хитов вручную (порядок — по дате)

## Важные правила

- Следовать `.docs/app/architecture-rules.md`
- Следовать `.docs/specs/` для PHP, JS, CSS, HTML
- SQL только в models, логика не в шаблонах
- Шаблоны админки — только в `templates/admin/{pages,components,partials}/`,
  публичные — в `templates/{pages,components,partials}/`. Не смешивать.
- Схема БД — только через новую миграцию, применённые не редактировать
- Загрузка файлов — только `storeUploadedImage()`, колонка — в `FILE_REFERENCES`
- Не трогать файлы вне раздела «Файлы для создания»

## Definition of Done

- [ ] Миграция применяется `php migrate.php` без ошибок, `database/schema.sql` обновлён
- [ ] В админке у категории загружается обложка; она видна в форме и в списке; замена и удаление работают
- [ ] Обложка категории видна в `/admin/files` как используемая (ссылка ведёт на форму категории)
- [ ] В форме товара отмечается «Хит продаж»; в списке товаров у него бейдж «Хит»
- [ ] `/` показывает Hero-слайдер с автосменой и переключением точками
- [ ] Блок категорий выводит категории из базы с обложками; клик ведёт на `/catalog/{slug}`; категория без обложки выглядит аккуратно
- [ ] Блок хитов выводит до 4 отмеченных товаров; если отмеченных нет — новые опубликованные; неопубликованные не попадают
- [ ] «В корзину» с главной кладёт товар в корзину, счётчик в шапке растёт
- [ ] Карточки сценариев и CTA ведут на существующие страницы, битых ссылок нет
- [ ] Записи блога на главной больше не выводятся, `/blog` работает
- [ ] Страница корректна на 375 / 768 / 1280 / 1440 px и в тёмной теме, в консоли нет ошибок (проверено Playwright)
- [ ] Обновлены `.docs/app/database-schema.md`, `.docs/product/logic/catalog.md`, `.docs/design/system/design-system.md` (если менялся CSS)
