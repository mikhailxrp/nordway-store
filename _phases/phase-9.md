# Phase 9 — Журнал NORDWAY

## Цель

Покупатель читает короткие статьи о маршрутах, советах и снаряжении, из статьи
видит подобранные к ней товары и одним кликом переходит в планировщик; свежие
статьи видны на главной.

## Порядок реализации

- **Таск 1 — Данные и админка журнала:** миграция `posts.rubric`,
  `posts.trip_type`, таблица `post_products`; модель (рубрики, товары статьи,
  выборки для витрины); валидатор; список и форма записи в админке переводятся
  на каркас админки по образцу товаров, в форме — рубрика, тип похода, выбор
  товаров и подсказка по разметке текста; пункт сайдбара «Журнал».
- **Таск 2 — Статьи и страницы журнала:** сид из 6 статей с обложками и
  привязанными товарами (заменяет служебные записи шаблона); безопасный
  рендер простой разметки текста; `/journal` (фильтр по рубрике, крупная
  свежая статья, сетка карточек), `/journal/{slug}` (текст, колонка
  «Снаряжение из статьи», переход в планировщик, «Читайте также»);
  301 с `/blog` на `/journal`.
- **Таск 3 — Главная и навигация:** секция «Истории за горизонтом» на главной
  (2 свежие статьи), «Журнал» в шапке, мобильном меню и колонка «Журнал»
  в подвале.

Вёрстка всех тасков — через `frontend-design`, финальная проверка — `design-slop`.

## Публичная часть

| Маршрут | Описание |
| ------- | -------- |
| `/journal` | Заголовок «Журнал NORDWAY», короткий лид; чипы рубрик «Все / Маршруты / Советы / Снаряжение» (`?rubric=routes\|tips\|gear`, неизвестное значение игнорируется); самая свежая статья выбранной рубрики — крупной горизонтальной карточкой (фото + рубрика, время чтения, заголовок, анонс); остальные — сетка `.journal-card` по 3 в ряд; пустое состояние для рубрики без статей; внизу плашка планировщика |
| `/journal/{slug}` | Хлебные крошки; бейдж рубрики, дата, «N мин чтения»; `<h1>`, крупный анонс; обложка на ширину контейнера; текст узкой колонкой (~68ch) с подзаголовками, списками и врезкой «Совет»; справа закреплённая колонка «Снаряжение из статьи» — компактные карточки привязанных опубликованных товаров и кнопка «Собрать комплект» → `/planner?trip_type=…` (если тип задан); на `≤ 1023px` колонка уходит под текст; внизу «Читайте также» — 2 статьи (сначала той же рубрики). Черновик или неизвестный slug — 404 |
| `/blog`, `/blog/{slug}` | 301-редирект на `/journal`, `/journal/{slug}` |
| `/` | Секция «Истории за горизонтом» (`#journal`): 2 свежие опубликованные статьи, ссылка «Все статьи» → `/journal`; без статей секция не выводится |
| шапка, мобильное меню, подвал | Пункт «Журнал» → `/journal` в навигации и мобильном меню; колонка «Журнал» в подвале: Маршруты, Советы, Снаряжение (`/journal?rubric=…`), Все статьи |

**Разметка текста статьи** (поле `content`, хранится как есть):
- пустая строка разделяет блоки; обычный блок — абзац `<p>`;
- строка `## Текст` — подзаголовок `<h2>`;
- подряд идущие строки `- текст` — список `<ul>`;
- строка `> текст` — врезка «Совет» (`<aside class="article-tip">`);
- сначала весь текст экранируется (`e()`), только потом размечается — HTML из
  базы в страницу не попадает.

**Время чтения:** `max(1, ceil(слов / 180))` минут, считается из `content`, не хранится.

## Админка

| Маршрут | Описание |
| ------- | -------- |
| `/admin/blog` | «Журнал»: таблица записей на каркасе `.admin-shell` по образцу `/admin/products` — обложка, заголовок, рубрика, статус, число товаров, дата; действия «Изменить», «Удалить» (POST + CSRF + подтверждение) |
| `/admin/blog/create`, `/admin/blog/{id}/edit` | Форма на `.admin-form-layout`: заголовок, slug, анонс, текст (с подсказкой по разметке), обложка, рубрика (select), тип похода для планировщика (select из `PRODUCT_PURPOSES`, «Не задан»), товары статьи (до 6, список чекбоксов по категориям), статус, позиция; ошибки у полей, введённое не теряется |

URL админки не меняется (`/admin/blog`), меняются только подписи: «Журнал», «Статья».

## База данных

| Таблица | Изменения |
| ------- | --------- |
| `posts` | + `rubric TEXT NOT NULL DEFAULT 'tips' CHECK (rubric IN ('routes', 'tips', 'gear'))`, + `trip_type TEXT NOT NULL DEFAULT ''` (пусто или ключ `PRODUCT_PURPOSES`, проверяется валидатором) |
| `post_products` | новая: `post_id INTEGER NOT NULL REFERENCES posts(id) ON DELETE CASCADE`, `product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE`, `sort_order INTEGER NOT NULL DEFAULT 0`, `PRIMARY KEY (post_id, product_id)`; индекс по `product_id` |

Миграция: `database/migrations/2026_12_19_100000_journal_rubrics_and_products.sql`.

Рубрики — константа `POST_RUBRICS` (`routes` Маршруты, `tips` Советы, `gear` Снаряжение)
в `config/journal.php`. Обложка уже учтена в `FILE_REFERENCES` (`posts.cover_file_id`) —
обновить только подпись на «Обложка статьи журнала».

**Демо-статьи** — сид `database/seeds/demo-posts.php` (запуск `php bin/seed.php`):
6 статей, обложки импортируются из `assets/img/blog/` через `importLocalImage()`,
товары привязываются по slug. Служебные записи шаблона («Что такое SDD Starter» и
две другие) удаляются сидом по slug вместе с их обложками.

| Статья | Рубрика | `trip_type` | Обложка |
|---|---|---|---|
| Алтай: три маршрута на первую неделю в горах | routes | trekking | `blog-altai-routes.webp` |
| Карелия на выходные: маршрут для новичков | routes | trekking | `blog-karelia-weekend.webp` |
| Кемпинг с комфортом: лагерь за 20 минут | tips | camping | `blog-camp-comfort.webp` |
| Одежда слоями: как не замёрзнуть и не вспотеть | tips | trekking | `blog-layering.webp` |
| Как облегчить рюкзак на 3 кг | gear | trekking | `blog-pack-weight.webp` |
| Спальная система: спальник, коврик и вкладыш | gear | camping | `blog-sleep-system.webp` |

Тексты — короткие и простые: анонс в 1–2 предложения, 3–4 блока с подзаголовками,
один список, одна врезка «Совет»; без выдуманных цифр, рейтингов и цитат людей.
Каждой статье — 2–4 существующих товара каталога.

## Прототипы

Источник — `.docs/product/prototype-map.md`.

**Страницы:**

- `prototypes/home.html` → `/` — секция «Истории за горизонтом»
  - блоки: `.store-section#journal`, `.store-section__head`, `.store-section__title`,
    `.store-section__link`, `.home-journal`, `.journal-card`, `.journal-card__media`,
    `.journal-card__img`, `.badge` (рубрика), `.journal-card__body`,
    `.journal-card__title`, `.home-journal__title-link`, `.journal-card__excerpt`,
    `.journal-card__meta`, `.journal-card__meta-item` (дата `<time>`, время чтения)
  - переходы: заголовок карточки → `/journal/{slug}` (в прототипе вёл в планировщик),
    ссылка секции «Все статьи» → `/journal` (в прототипе «Подборки к маршрутам»)
- шапка и подвал (`prototypes/home.html`) → `templates/partials/header.tpl`, `footer.tpl`
  - блоки: `.store-header__nav-item` / `.store-header__nav-link` «Журнал»,
    `.mobile-nav__link`, колонка подвала `.store-footer__col-title` «Журнал» +
    `.store-footer__list`
  - переходы: «Серия Traverse» из прототипа подвала не выводится
- **`/journal` и `/journal/{slug}` — прототипов нет.** Собираются из дизайн-системы
  (`prototypes/ui/app-components.html` — `.journal-card`; `general.html` — `.chip`,
  `.badge`, `.breadcrumbs`) и каркаса витрины: `.store-section`, `.page-breadcrumbs`,
  `.product-card.product-card--compact` для товаров статьи, `.catalog-planner-cta`
  для плашки планировщика, пустое состояние по образцу `.catalog-empty`. Новые блоки:
  `.journal-hero`, `.journal-rubrics`, `.journal-lead-card` (крупная свежая статья),
  `.journal-grid`, `.article-head`, `.article-cover`, `.article-layout`,
  `.article-body` (типографика текста), `.article-tip`, `.article-gear`, `.article-more`.
- `prototypes/admin/products.html`, `prototypes/admin/product-form.html` → образец
  для `/admin/blog` и формы статьи
  - блоки: `.admin-shell`, `.admin-page-head`, `.admin-panel`, `.admin-toolbar`,
    `.admin-products-table` (карточки на `≤ 1280px`), `.admin-product-cell`,
    `.admin-form-layout`, `.field`, `.select`, `.control`, `.image-field`

**Компоненты (все уже есть в `assets/css/blocks/`):** `card.css` (`.journal-card`,
`.product-card--compact`), `badge.css` (`.badge`, `.chip`), `nav.css` (`.breadcrumbs`),
`store-shell.css`, `admin-shell.css`, `input.css`, `button.css`, `empty-state.css`,
`table.css`. Новый файл — только секция `assets/css/sections/journal.css`
(страницы журнала и статьи); секция главной — уже в `sections/home.css` (`.home-journal`).

**JS-модули:** новых нет. `store-nav.js` (шапка, мобильное меню),
`confirm-submit.js` (подтверждение удаления в админке), `theme-toggle.js`.
Фильтр рубрик — обычные ссылки с `aria-current`.

Вёрстку, CSS-классы и структуру разметки брать из прототипов напрямую.
Если прототипа нет — придерживаться дизайн-системы (`prototypes/ui/` — `ui.html`,
`general.html`, `app-components.html`).

## Файлы для создания

**Таск 1 — Данные и админка**
- [ ] `database/migrations/2026_12_19_100000_journal_rubrics_and_products.sql`
- [ ] `config/journal.php` — `POST_RUBRICS`
- [ ] `config/files.php` — подпись обложки
- [ ] `app/models/posts.php` — `rubric`, `trip_type` в create/update;
      `getPostProductIds()`, `savePostProducts()` (в транзакции с записью);
      `getPublishedJournalPosts(?string $rubric, int $limit)`,
      `getLatestJournalPosts(int $limit)`, `getRelatedJournalPosts(int $postId, string $rubric, int $limit)`,
      `getPublishedPostProducts(int $postId)` (только опубликованные товары)
- [ ] `app/validators/PostValidator.php` — рубрика, тип похода, товары (существуют, без дублей, не больше 6)
- [ ] `app/controllers/admin/blog/list.php`, `create.php`, `edit.php` — новые поля и данные для формы
- [ ] `templates/admin/pages/blog/list.tpl`, `form.tpl` — переписать на каркас админки
- [ ] `templates/admin/components/admin-sidebar.tpl` — подпись «Журнал»

**Таск 2 — Статьи и страницы журнала**
- [ ] `database/seeds/demo-posts.php` — 6 статей, рубрики, тип похода, slug товаров
- [ ] `bin/seed.php` — привязка товаров к статьям, импорт обложек, удаление служебных записей
- [ ] `app/helpers/journal.php` — `renderArticleText()`, `getReadingMinutes()`,
      `buildJournalUrl()`; подключение в `app/core/helpers.php`
- [ ] `app/controllers/journal/index.php`, `list.php`, `view.php`
- [ ] `app/controllers/blog/index.php` — 301 на `/journal…`
- [ ] `config/routes.php` — маршрут `journal`
- [ ] `templates/pages/journal/list.tpl`, `view.tpl`
- [ ] `templates/components/journal-card.tpl` — карточка `.journal-card` (журнал и главная)
- [ ] удалить `templates/pages/blog/list.tpl`, `view.tpl`
- [ ] `assets/css/sections/journal.css` + подключение в `assets/css/main.css`

**Таск 3 — Главная и навигация**
- [ ] `app/controllers/home.php` — 2 свежие статьи
- [ ] `templates/pages/home.tpl` — секция «Истории за горизонтом»
- [ ] `templates/partials/header.tpl` — «Журнал» в навигации и мобильном меню
- [ ] `templates/partials/footer.tpl` — колонка «Журнал» (подвал на 5 колонок, как в прототипе)

**Документация (в том же таске, где появляется логика)**
- [ ] `.docs/product/logic/journal.md` (новый) — рубрики, товары статьи, разметка
      текста, время чтения, редирект с `/blog` + строка в таблице «Бизнес-логика» в `CLAUDE.md`
- [ ] `CLAUDE.md` — раздел «Референс-модуль»: `blog` стал журналом, а не эталоном
      под удаление; шаблоном для новых CRUD-разделов теперь служат товары
- [ ] `.docs/app/database-schema.md` + `php bin/dump-schema.php`
- [ ] `.docs/product/prototype-map.md` — отличия секции на главной, страницы журнала без прототипа
- [ ] `.docs/design/system/design-system.md` — `sections/journal.css`, типографика статьи

## Что НЕ входит в фазу

- Комментарии, лайки, отзывы к статьям
- Поиск по журналу, теги, авторы, пагинация (при 6 статьях не нужна; список ограничен 24 записями)
- Визуальный редактор (Editor.js), картинки внутри текста, таблицы и ссылки в разметке
- Готовые экспертные комплекты (`.home-kits`) и пресеты планировщика из статьи (`?preset=`)
- Подписка на рассылку (`.newsletter-strip`), соцсети в подвале
- SEO-разметка статей (`Article`, Open Graph) — отдельной задачей после `/seo-audit`

## Важные правила

- Следовать `.docs/app/architecture-rules.md` и `.docs/app/ARCHITECTURE.md`
- Следовать `.docs/specs/` для PHP, JS, CSS, HTML
- SQL только в models, логика не в шаблонах; разметка текста — только через
  `renderArticleText()`, которая экранирует ввод до разбора
- Все мутации админки — POST + `csrfField()` / `verifyCsrfToken()`, PRG через `redirectTo()`;
  обложка — только через `storeUploadedImage()`
- `rubric` и `trip_type` из `$_GET` / `$_POST` — только из белых списков
- Flash-сообщения — через компоненты `flash-stack.tpl`
- Шаблоны админки — только в `templates/admin/{pages,components,partials}/`,
  публичные — в `templates/{pages,components,partials}/`. Не смешивать.
- Схема — только миграцией, `schema.sql` — через `php bin/dump-schema.php`
- Не трогать файлы вне раздела «Файлы для создания»

## Definition of Done

- [ ] Миграция применяется `php migrate.php` без ошибок; `schema.sql` и `database-schema.md` актуальны; удаление статьи удаляет её привязки к товарам
- [ ] `php bin/seed.php` создаёт 6 статей с обложками и товарами; повторный запуск не плодит дубли; служебных записей шаблона больше нет
- [ ] В `/admin/blog` можно создать, изменить и удалить статью с рубрикой, типом похода и товарами; неизвестная рубрика, тип или товар и больше 6 товаров дают ошибку у поля, введённое не теряется
- [ ] `/journal` показывает крупную свежую статью и сетку остальных; чипы рубрик фильтруют список, у рубрики без статей — пустое состояние; черновики не видны
- [ ] Статья выводит подзаголовки, списки и врезку «Совет» из разметки; `<script>` в тексте выводится как текст
- [ ] В колонке «Снаряжение из статьи» только опубликованные товары; «Собрать комплект» открывает `/planner` с типом похода статьи; «Читайте также» показывает 2 другие статьи
- [ ] `/blog` и `/blog/{slug}` отдают 301 на `/journal` и `/journal/{slug}`; черновик и неизвестный slug — 404
- [ ] На главной секция «Истории за горизонтом» с 2 свежими статьями и ссылкой «Все статьи»; «Журнал» есть в шапке, мобильном меню и подвале, все ссылки рабочие
- [ ] `/`, `/journal`, `/journal/{slug}`, `/admin/blog` и форма статьи корректны на 375 / 768 / 1280 / 1440 px и в тёмной теме, без JS-ошибок в консоли (проверено в браузере), прошли `design-slop`
- [ ] В `features.md` пункт «Туристический журнал / статьи о маршрутах с привязкой рекомендованной экипировки и готовых комплектов» остаётся `[ ]` с пометкой `— *частично в Phase 9: журнал и товары к статьям, без готовых комплектов*`
