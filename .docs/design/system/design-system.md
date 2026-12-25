# Дизайн-система NORDWAY

> Документ ведётся **по фактическому CSS** в `public/assets/css/`.
> Источник токенов: `.docs/design/system/variables.json`, направление: `.docs/design/direction.md`.
> Интерактивная витрина: `prototypes/ui/ui.html`, `prototypes/ui/general.html`, `prototypes/ui/app-components.html`.

## Overview

Природный outdoor-editorial e-commerce: тёплый песочный фон страницы `#F5F3EE`, белые карточки `#FFFFFF`, глубокий хвойно-графитовый `#202820` для каркаса и кнопок карточек, природный оливковый `#59674C` для тегов/новинок и тёплая терракота `#D87936` для ключевых CTA-действий, рейтинга и скидок. Все цвета компонентов вынесены в CSS-переменные `:root` с парным переопределением в `.dark-mode`.

## Colors

Определены в `public/assets/css/base/vars.css`:

| Токен | Light (`:root`) | Dark (`.dark-mode`) | Назначение |
|---|---|---|---|
| `--color-bg` | `#F5F3EE` | `#141914` | Фон страницы |
| `--color-surface` | `#FFFFFF` | `#1D241D` | Карточки, формы, модальные окна |
| `--color-surface-muted` | `#EAE6DD` | `#262F26` | Подложка фото, плитки характеристик |
| `--color-primary` | `#202820` | `#F3F1EC` | Основной бренд-цвет, кнопки карточек |
| `--color-secondary` | `#59674C` | `#758765` | Природный акцент, бейджи новинок/рубрик |
| `--color-accent` | `#D87936` | `#E08645` | Главные CTA, рейтинг, скидки, счётчик корзины |
| `--color-accent-text` | `#9E4E18` | `#EB9557` | Текстовые акцентные ссылки (контраст ≥ 4.5:1) |
| `--color-text` | `#202820` | `#F3F1EC` | Основной текст |
| `--color-text-secondary` | `#4A5449` | `#C5CBC2` | Описания, подзаголовки |
| `--color-text-muted` | `#5D665B` | `#9BA498` | Мета-данные, хлебные крошки, плейсхолдеры (контраст ≥ 4.5:1) |
| `--color-border` | `#DDD8CE` | `#2E382E` | Базовые границы |
| `--color-success` | `#3F6E4A` | `#6FB07C` | В наличии, проверенная покупка |
| `--color-warning` | `#8A5A00` | `#E0A444` | Предупреждения (недостающие позиции, малый остаток) |
| `--color-danger` | `#B84238` | `#E4756B` | Ошибки валидации, удаление |
| `--color-info` | `#3D5D6E` | `#7EA8BE` | Информационные сообщения |

Продуктовые статусы: `--color-product-sale` (`#D87936`), `--color-product-new` (`#59674C`), `--color-product-hit` (`#202820`), `--color-product-out-of-stock` (`#6D736B`).

## Typography

Подключены локально в `public/assets/css/base/fonts.css` (без CDN):
- **Заголовки (`--font-heading`):** `Manrope` (variable `400–800`, latin + cyrillic)
- **Основной текст (`--font-body`):** `Inter` (variable `400–700`, latin + cyrillic), базовый размер `16px` (`--text-base: 1rem`)
- **Технические данные (`--font-mono`):** `JetBrains Mono` (артикулы, коды, технические метаданные)
- Для цен, веса, счётчиков и таблиц используется `font-variant-numeric: tabular-nums`.
- Абзацы `p` ограничены мерой `--measure: 68ch`.

## Layout

- Основной контейнер: `--container-width: 1280px`, узкий контейнер `--container-narrow: 784px`.
- Каркас страниц дизайн-системы (`public/assets/css/blocks/ds-layout.css`, `ds-sidebar.css`):
  - `>= 900px`: двухколоночный grid — слева sticky-сайдбар `264px` с собственной прокруткой (`height: 100vh; overflow-y: auto`), справа контент до `1040px`.
  - `< 900px`: верхняя закреплённая строка с кнопкой «Разделы», раскрывающей вертикальный список.
- Полная адаптивность от `320px` без горизонтальной прокрутки страницы; таблицы обёрнуты в `.table-scroll`.
- Плавные межстраничные переходы (`@view-transition { navigation: auto; }` в `base/base.css`, `180ms cubic-bezier(0.22, 1, 0.36, 1)`, отключаются при `prefers-reduced-motion: reduce`) с фиксацией шапки (`view-transition-name: store-header` в `store-shell.css`) и каркаса админки (`admin-sidebar`, `admin-topbar` в `admin-shell.css`); `scrollbar-gutter: stable` на `html` предотвращает горизонтальный сдвиг между короткими и длинными страницами.

## Elevation & Depth

Глубина строится в первую очередь контрастом поверхностей (`--color-bg` → `--color-surface` → `--color-surface-muted`) и тонкими границами `1px`.
Шкала теней в `vars.css`: `--shadow-xs`, `--shadow-sm`, `--shadow-md`, `--shadow-lg`, `--shadow-xl`, `--shadow-card` (с усилением непрозрачности в `.dark-mode`).
Оверлей модальных окон затемнён (`rgba(14, 18, 14, 0.72)` / `rgba(6, 9, 6, 0.8)` в `.dark-mode`) с размытием `backdrop-filter: blur(6px)` и плавным переходом `280ms cubic-bezier(0.22, 1, 0.36, 1)`; аккордеон раскрывается и сворачивается плавно через `grid-template-rows` (`300ms`), табы переключаются с плавной анимацией индикатора и появлением панели (`260ms`). Toast-уведомления строятся без рамки, различаясь семантической заливкой фона (`success`, `warning`, `error`, `info`) с контрастным светлым текстом и SVG-иконкой.

## Shapes

- Кнопки и поля ввода: `--radius-button`, `--radius-input` (`0.5rem` / `8px`)
- Карточки и изображения: `--radius-card`, `--radius-image` (`0.75rem` / `12px`)
- Бейджи: `--radius-badge` (`0.375rem` / `6px`)
- Модальные окна и крупные панели: `--radius-xl` (`1rem`), Hero и виджет планировщика: `--radius-2xl` (`1.25rem`)
- Чипы, аватары, круглые кнопки-стрелки: `--radius-full` (`9999px`)

## Components

Файлы стилей в `public/assets/css/`:
- `base/`: `fonts.css`, `vars.css`, `reset.css`, `base.css`
- `blocks/`: `button.css`, `input.css` (включая `.swatch-thumbs__preview--custom` через CSS-переменную `--swatch-color`, `.swatch-thumbs__preview--light` для светлых оттенков, состояния `[aria-disabled="true"]` у `.swatch-thumbs__item` и `.size-badges__item`, зону нажатия `44px` у `.size-badges__item` на `pointer: coarse`), `card.css` (включая растянутую ссылку `.journal-card__link` — вся карточка статьи кликабельна, hover — граница `--color-border-strong` и `--shadow-md`, фокус на `::after`; пустая звезда `.rating-stars__empty` цветом `--star-empty-color`; компактная `.product-card--compact` в блоке «С этим товаром берут»: цена и кнопка в один ряд, на `≤ 539px` фото 104px слева), `badge.css` (скрытый бейдж `.badge[hidden]` не занимает места; включая `.badge--accent` — `--color-accent-text` на `--color-accent-soft`, контраст ≥ 5:1 в обеих темах: «Осталось купить» у проекта, метка готового комплекта), `table.css`, `modal.css`, `alert.css`, `flash-stack.css` (плавающий слой flash-уведомлений `.flash-stack` для витрины и админки: `position: fixed` в правом нижнем углу, как `.toast-stack`, `z-index: 110` — над шапкой, мобильным меню и сайдбаром админки, под тостами; ширина до 420px, на `≤ 479px` во всю ширину с отступом `--space-3`; тень `--shadow-lg`, появление снизу вверх, закрытие вниз, без анимации при `prefers-reduced-motion`; содержимое страницы не сдвигает. Разметка — только через `templates/components/flash-stack.tpl` и `templates/admin/components/flash-stack.tpl`: успех закрывается через 5 с, ошибка через 10 с, у обоих крестик; ошибки валидации форм остаются у полей), `nav.css`, `ds-layout.css`, `ds-sidebar.css`, `ds-showcase.css`, `app-components.css`, `store-shell.css` (включая выпадающие меню шапки `.store-header__dropdown`, панель быстрого поиска `.store-header__search-panel`, иконку профиля `.store-header__icon-action` с активным состоянием `[aria-current="page"]` и иконку сравнения со счётчиком `.counter-badge`, скрывающуюся на `≤ 479px` через `.store-header__action-desktop` при наличии пункта «Сравнение» в `.mobile-nav`; на `≤ 559px` промежуток между кнопками шапки — 2px вместо `--space-2`, иначе они не помещаются; подвал `.store-footer--page` — бренд + 5 колонок ссылок, на `≤ 1099px` бренд во всю ширину и 3 колонки, на `≤ 539px` — 2), `admin-shell.css` (включая карточный вид `.admin-orders-table` и `.admin-order-items-table` на `≤ 768px`, вертикальную раскладку `.admin-variant-row` / `.admin-variant-row--error` / `.admin-variant-row__footer` и `.admin-product-cell__meta`; форма статьи журнала — `.admin-article-editor` (моноширинный textarea), подсказка по разметке `.admin-markup-hint`, выбор товаров `.admin-picker` с группами по категориям и прокруткой до 360px; группа сайдбара «Система» — нативный `<details class="admin-sidebar__collapse">` с переключателем `.admin-sidebar__collapse-toggle` (44px, шеврон поворачивается на 180°), свёрнута по умолчанию и раскрыта, если открыт один из её разделов) (+ базовые модули админки)
- Отзывы (Phase 13): `rating-input.css` — выбор оценки радиокнопками-звёздами (зона нажатия 44px, без JS, подпись оценки справа, на `≤ 479px` под звёздами); `.reviews-summary` и `.review-card` в `app-components.css` (ширина полос — `--bar-value`, в сводке отзыв обрезан до 6 строк); `.product-reviews` в `sections/product.css`; `.account-review-*` в `sections/account.css`; `.admin-reviews` — список с разделителями вместо таблицы — в `admin-shell.css`.
- `sections/`: `hero.css`, `home.css` (включая `.home-kits--three` для 3 карточек `.expert-kit-card` с вертикальной раскладкой на `> 1024px`, 2+1 горизонтальной на `640–1024px`, растянутой ссылкой `.expert-kit-card__title-link` и строкой `.expert-kit-card__footer`), `catalog.css` (включая `.catalog-sidebar--static`, мобильный drawer `.catalog-sidebar` с учётом `prefers-reduced-motion`, группы `.catalog-filters__fieldset`/`.catalog-filters__actions`, плавное состояние загрузки `.catalog-results.is-loading`, подсветку `.catalog-sidebar__cat-btn[aria-current="page"]`, контрастный ховер активных чипов и зоны нажатия `≥ 44px` на `pointer: coarse`), `product.css` (страница товара `/product/{slug}`: квадратная сцена `.product-gallery__stage` с `object-fit: contain` и плавным hover-зумом `scale(2.5)` через `--zoom-x`/`--zoom-y` при `.is-zooming` с учётом `prefers-reduced-motion`, блок покупки `.product-buy-box--page`, кнопка сравнения, сердце `.product-gallery__stage-action--wish` — у добавленного товара контур залит `--color-accent-text`; без фото сцена занимает всю ширину галереи), `cart.css` (раскладка `/cart`, `/checkout`, `/checkout/done` ; flash-уведомления вынесены в `blocks/flash-stack.css`), `compare.css` (страница `/compare`: `.compare-head`, `.compare-board`, `.compare-pair-picker`, `.compare-table` со sticky-колонкой параметров на десктопе и двухколоночным режимом без горизонтального скролла на `≤ 768px`, `.compare-product` с унифицированным `1/1` превью `object-fit: contain` и кнопкой удаления, активные состояния `.product-card__icon-btn[aria-pressed="true"]` и `.product-buy-box__secondary-row .btn.is-active`, зоны нажатия `44px` на `pointer: coarse`), `favorites.css` (страница `/favorites`: `.favorites-page`, `.favorites-head` с числом товаров `tabular-nums`; залитое сердце `.product-card__icon-btn--wish[aria-pressed="true"]`; иконка шапки `.store-header__action-favorites` скрыта на `≤ 559px` — седьмая кнопка не помещается, остаётся пункт `.mobile-nav`; трёхзначный счётчик `.store-header__badge--wide` сдвинут к углу), `planner.css` (страница `/planner` — `.planner-*`, `.planner-form__kit-note`, `.kit-config__head-row`, `.kit-config__mode-links`, `.kit-config__lead`, `.kit-config__heading`, `.kit-config__budget-status`, `.kit-config__groups`, `.kit-config__item-link`, `.kit-config__item--unavailable`, `.kit-config__unavailable-badge`, `.kit-config__footer-form`, `.planner-save-form`, `.planner-save-modes`, `.alt-picker-*` — и матрица правил админки `/admin/planner` — `.planner-admin-form`, `.planner-matrix`, `.planner-rule-tag` с зоной нажатия `44px` на `pointer: coarse`), `account.css` (страницы входа/регистрации/восстановления `.auth-page`/`.auth-shell` и личного кабинета `/account/*`: раскладка `.account-layout` (колонка 288px + контент, на `≤ 959px` — одна колонка), тёмная карточка покупателя `.account-pass` в цветах подвала (переменные `--account-pass-*` в `:root` и `.dark-mode`, аватар-инициалы в акцентном цвете, статистика `tabular-nums`, навигация из 5 пунктов с текущим пунктом по `aria-current` — полоса слева, на `≤ 959px` 5 плиток, на `≤ 479px` ряды 3 + 2 с полосой снизу), заголовок `.account-main__head` / `.account-main__head--split`, раздел проектов `.account-trips-list` и дополнения `.saved-trip-card__heading-group` / `__date` / `__notes` / `__stat-sub` / `__action-form`, блок готовности `.account-route` (шаги на пунктирной линии, пройденный отрезок — сплошной `--color-success`, на `≤ 639px` вертикально, состояние `--ready` на `--color-success-soft`), панели `.account-panel`, форма `.account-profile-form` в 2 колонки, строки `.account-facts`, `.account-orders-table` с карточным видом на `≤ 639px` и зоной нажатия `44px` на `pointer: coarse`, `.account-order-layout` (в одну колонку на `≤ 1199px`), `.account-form-card`), `journal.css` (журнал `/journal` и статья `/journal/{slug}`: `.journal-hero`, чипы рубрик `.journal-rubrics` со счётчиками `tabular-nums`, крупная карточка `.journal-lead` (7fr/5fr, на `≤ 899px` в колонку, лёгкий zoom фото на hover без него при `prefers-reduced-motion`), сетка `.journal-grid` 3/2/1, бейдж рубрики `.journal-badge--gear` (`--color-accent-active` / в тёмной теме `--color-accent` с тёмным текстом — контраст ≥ 5:1; `.badge--sale` для рубрики не используется — 3.1:1), `.article-head`, обложка `.article-cover` 12:5, `.article-layout` (текст ~68ch + закреплённая колонка `.article-gear`), блок готового комплекта `.article-kit` (две колонки `1.35fr / 0.65fr`, на `≤ 900px` вертикально; миниатюры `.article-kit__thumbs`, сводка цены/веса и кнопки «Добавить комплект в корзину» и «Открыть в планировщике`; переменные `--article-kit-*`), типографика `.article-body` (абзац 1.0625rem / `--leading-relaxed`, `h2` — `--font-size-2xl`, маркер списка — акцентная черта 10×2px), врезка `.article-tip` с маской горного знака NORDWAY; переменные `--article-tip-*`, `--article-list-mark`, `--journal-*` в `:root` и `.dark-mode`) (+ секции админки)
- `utils/`: `utils.css`

Интерактивные ES-модули в `public/assets/js/modules/` (подключены в `public/assets/js/main.js` на `DOMContentLoaded`):
- `modal.js`, `tabs.js`, `accordion.js`, `ds-sidebar.js`, `ui-controls.js`, `theme-toggle.js`, `notify.js`, `store-nav.js`, `hero-slider.js`, `store-actions.js`, `catalog-filters.js`, `compare-table.js`, `product-page.js`, `gear-planner.js`, `admin-ui.js` (+ модули админки).

## Do's and Don'ts

**Делаем:**
- Все цвета объявляем в `:root` с парой в `.dark-mode`; компоненты только читают переменные.
- Для иконок используем контурные и залитые SVG с `currentColor`, `aria-hidden="true"`, `focusable="false"`.
- Сохраняем зону нажатия не ниже `44px` на интерактивных элементах и видимый `:focus-visible`.
- При изменении `public/assets/css/` обновляем этот файл в том же таске.

**Не делаем:**
- Никаких CSS-фреймворков, SCSS, CDN, inline-стилей и inline-JS.
- Никаких эмодзи/юникод-иконок, градиентного текста, ALL-CAPS рубрик над заголовками и полос `border-left > 1px`.
- Никаких горизонтальных меню на страницах `prototypes/ui/` — только вертикальный сайдбар слева.
