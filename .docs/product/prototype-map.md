# Prototype Map

Прототипы — статические HTML/CSS/JS страницы без бэкенда для интернет-магазина туристического снаряжения **NORDWAY**.
Расположены в папке `prototypes/`, стили и скрипты подключены из `public/assets/css/main.css` и `public/assets/js/main.js`.
Используются как единый источник разметки, BEM-классов и интерактивного поведения при реализации фаз.

---

## Страницы публичной части

### Главная страница — `prototypes/home.html`

**Назначение:** витрина магазина NORDWAY, знакомство с ассортиментом и точками входа в каталог, карточку товара и умный планировщик экипировки.

**Содержимое:**
- Верхняя полоса доставки (`.store-header__bar`, закрывается по `[data-bar-close]`, добавляет `.is-bar-hidden` на `<html>`)
- Липкая шапка сайта (`.store-header.store-header--page`): логотип `.brand-logo`, навигация с выпадающими меню (`.store-header__dropdown`: «Каталог», «Экипировка»), панель быстрого поиска (`.store-header__search-panel`), переключатель темы (`[data-theme-toggle]`), избранное, корзина со счётчиком (`.counter-badge[data-cart-count]`) и плавное мобильное меню (`.mobile-nav`)
- Полноширинный Hero-слайдер на `100vh` (`.home-hero`, секция `sections/home.css`, `[data-hero-slider]`): 3 слайда с плавным кроссфейдом (`hero-main.webp`, `hero-camp.webp`, `hero-trail.webp`), `<h1>`, лид, 2 CTA-кнопки, индикаторы `.home-hero__dots`
- Секция категорий «Всё, что нужно в пути» (`.home-categories`): сетка 3×2 карточек `.category-card` (Рюкзаки, Палатки, Обувь, Одежда, Спальные системы, Аксессуары)
- Секция сценариев «Куда отправимся?» (`.home-activities`): 4 портретные карточки `.activity-card` с круглой кнопкой `.btn--circle-arrow` (Треккинг, Кемпинг, Горные походы, Автопутешествия)
- Секция бестселлеров «Готовы к испытаниям» (`.products-grid`): 4 карточки `.product-card` с бейджами, рейтингом, избранным (`[data-wishlist-toggle]`) и кнопкой «В корзину» (`[data-add-to-cart]`)
- Виджет быстрого старта планировщика «Большое путешествие начинается со сборов» (`.planner-widget.planner-widget--photo`): GET-форма с 4 селектами (тип путешествия, сезон, длительность, бюджет)
- Готовые комплекты «Собрано для приключений» (`.home-kits`): 2 карточки `.expert-kit-card` (Weekend, Expedition) с фото, ценой и весом
- Туристический журнал «Истории за горизонтом» (`.home-journal`): 2 карточки `.journal-card` с бейджем рубрики, датой и временем чтения
- Полоса подписки на рассылку (`.newsletter-strip`, `[data-newsletter-form]`)
- Полноширинный подвал (`.store-footer.store-footer--page`) с брендингом, соцсетями и 4 колонками ссылок

**Переходы:**
- → `catalog.html` (и с якорями `#backpacks`, `#tents`, `#footwear`, `#clothing`, `#sleeping`, `#accessories`) — пункты меню «Каталог», поиск в шапке (`form action`), кнопка «Выбрать снаряжение», карточки категорий, «Весь каталог», «Все бестселлеры», ссылки в подвале
- → `planner.html` (и с параметрами `?trip=…`, `?preset=weekend|expedition|altai`) — меню «Экипировка», кнопка «Собрать экипировку», карточки сценариев, форма виджета планировщика, готовые комплекты, статьи журнала
- → `product.html` (и `#delivery`) — карточки бестселлеров, мобильное меню, ссылки в подвале
- → `admin/login.html` — ссылка «Панель управления» в подвале

**Отличия реализации (Phase 3, Phase 6, Phase 7, Phase 8, Phase 9, Phase 10, `/`):**
- Секция подписки (`.newsletter-strip`) не выводится.
- Секция «Собрано для приключений» (`#expert-kits`, Phase 10): до 3 доступных комплектов карточками `.expert-kit-card` в `.home-kits.home-kits--three` (3 колонки с вертикальными карточками на `> 1024px`, 2+1 горизонтальная на `640–1024px`, 1 колонка на мобильном); без ссылки «Все комплекты», точная цена без «от», вес и число позиций; ссылка ведёт на `/planner?kit={slug}`. Без доступных комплектов секция и ссылки «Готовые комплекты» в шапке, мобильном меню и подвале не выводятся.
- На `/journal/{slug}` (Phase 10) между `.article-layout` и «Читайте также» добавлен блок `.article-kit` «Готовый комплект по этому маршруту» (если у статьи привязан доступный комплект): название, бейдж, параметры, цена, вес, число позиций, миниатюры товаров, кнопки «Добавить комплект в корзину» (`POST /cart/add-kit`) и «Открыть в планировщике».
- На `/planner?kit={slug}` (Phase 10) добавлены заголовок готового комплекта (`.kit-config__head-row`, ссылки «Другие комплекты» и «Подобрать заново»), предупреждение о снятых с публикации позициях и пояснение `.planner-form__kit-note` под кнопкой «Пересчитать комплект».
- В админке (Phase 10) добавлен раздел `/admin/kits` (таблица и форма на `.admin-shell` / `.admin-form-layout`) и поле «Готовый комплект» в форме статьи `/admin/blog`.
- Секция «Истории за горизонтом» (`.home-journal`, Phase 9) выводит 2 свежие опубликованные статьи через компонент `templates/components/journal-card.tpl`; вся карточка кликабельна (растянутая ссылка `.journal-card__link` вместо `.home-journal__title-link`), заголовок ведёт на `/journal/{slug}`, ссылка секции — «Все статьи» → `/journal` (в прототипе «Подборки к маршрутам» → планировщик). Бейджи рубрик: `routes` — `.badge--new`, `tips` — `.badge--hit`, `gear` — `.journal-badge--gear`. Без статей секция не выводится.
- В шапке — пункт «Журнал» (`.store-header__nav-link`) и пункт в `.mobile-nav`; в подвале — колонка «Журнал» (Маршруты, Советы, Снаряжение, Все статьи), подвал на 5 колонок ссылок, как в прототипе (на `≤ 1099px` бренд во всю ширину и 3 колонки, на `≤ 539px` — 2). Ссылка «Серия Traverse» из прототипа подвала не выводится.

**Страницы журнала без прототипа (Phase 9):**
- `/journal` — `.journal-hero` (`<h1>`, лид, чипы рубрик `.journal-rubrics` со счётчиками — ссылки `.chip` с `aria-current`), крупная свежая статья `.journal-lead` (обложка + текст, вся карточка кликабельна), сетка `.journal-grid` из `.journal-card` (3 / 2 / 1 колонки), пустое состояние по образцу `.catalog-empty`, плашка `.catalog-planner-cta`.
- `/journal/{slug}` — `.article-head` (бейдж рубрики-ссылка, дата, время чтения, `<h1>`, анонс), `.article-cover` (12:5, на `≤ 639px` 16:9), `.article-layout` (текст `.article-body` ~68ch + закреплённая колонка `.article-gear` 280–340px, на `≤ 1023px` — под текстом), врезка `.article-tip` с горным знаком NORDWAY, строки товаров `.article-gear__item` (вместо `.product-card--compact` — компактнее для узкой колонки), «Читайте также» — `.home-journal`.
- `/admin/blog` и форма статьи переведены на каркас `.admin-shell` по образцу `admin/products.html` и `admin/product-form.html`; новые блоки формы — `.admin-markup-hint` (подсказка по разметке текста) и `.admin-picker` (выбор товаров по категориям).
- Форма `.planner-widget__form` отправляет GET на `/planner` с именами полей планировщика `trip_type`, `season`, `duration`, `budget` (вместо `trip`/`days` прототипа) и значениями из `config/catalog.php` (`roadtrip` вместо `overland`); 4 карточки `.activity-card` ведут на `/planner?trip_type=trekking|camping|mountain|roadtrip`.
- В секции бестселлеров для товаров с активными вариантами выводится цена «от N ₽» и ссылка «Выбрать» в карточку товара; на каждой карточке доступны сердце избранного (POST `/favorites/add` / `/favorites/remove`, Phase 12) и под ним кнопка сравнения (`.product-card__icon-btn`, POST `/compare/add` / `/compare/remove`).
- Общие шапка (`templates/partials/header.tpl`) и подвал (`templates/partials/footer.tpl`) в Phase 8:
  - в шапке два дропдауна (`[data-dropdown]`): «Каталог» (Весь каталог + 6 категорий из БД со счётчиками опубликованных товаров) и «Экипировка» (Умный планировщик, Подбор по маршруту → `/#activities`, Сравнение); ссылки «Журнал», «Готовые комплекты» и «Админка» не выводятся;
  - в блоке действий шапки: поиск (`.store-header__search-panel`), тема, избранное со счётчиком → `/favorites` (Phase 12, на `≤ 559px` скрыто), сравнение со счётчиком, иконка профиля (SVG из `prototypes/ui/app-components.html`, `site_header`: гость → `/login`, покупатель → `/account`, админ → `/admin`), корзина, бургер;
  - в мобильном меню (`.mobile-nav`): Главная, Каталог, Умный планировщик, Избранное, Сравнение, Корзина, Вход/Личный кабинет/Панель управления, внизу — кнопка «Переключить тему» и CTA «Собрать экипировку» → `/planner`;
  - в подвале: бренд и слоган (без соцсетей VK/TG/YT), 4 колонки ссылок («Каталог», «Экипировка», «Покупателям», «О компании») и нижние юридические ссылки (`/pages/privacy-policy`, `/pages/terms-of-use`); ссылки «Панель управления» в подвале нет.

---

### Каталог товаров — `prototypes/catalog.html`

**Назначение:** подбор снаряжения с фильтрацией по outdoor-параметрам (категория, цена, вес, сезонность, назначение, наличие), сортировкой и активными чипами фильтров.

**Содержимое:**
- Шапка `.store-header--page` с поиском и мобильным меню `.mobile-nav`
- Хлебные крошки (`.page-breadcrumbs`, `.breadcrumbs__list`)
- Шапка каталога (`.catalog-hero`): `<h1>Каталог снаряжения</h1>`, подзаголовок, живой счётчик товаров (`[data-catalog-count]`)
- Сайдбар фильтров (`.catalog-sidebar`, `.catalog-filters`, на `≤ 1024px` — выдвижной drawer с подложкой `.catalog-sidebar__backdrop`): список категорий (`.catalog-sidebar__cat-btn`), ползунки цены и веса (`.range-field`, `.range-slider`), чекбоксы сезонности и назначения (`.control`), тумблер «Только в наличии» (`.toggle`), кнопка сброса
- Приглашение в планировщик (`.catalog-planner-cta`)
- Панель управления списком (`.catalog-toolbar`): кнопка «Фильтры» для планшетов/мобильных и селект сортировки (`[data-catalog-sort]`: по популярности, дешевле, дороже, легче, по рейтингу)
- Строка активных удаляемых чипов (`.catalog-chips`, `.chip.chip--active`)
- Сетка из 9 карточек товаров (`.catalog-grid`, `.product-card`) с избранным (`[data-wishlist-toggle]`), сравнением (`[data-compare-toggle]`), статусом «Нет в наличии» (`.product-card--out-of-stock`) и кнопкой «В корзину»
- Пустое состояние (`.catalog-empty`) с кнопкой сброса фильтров
- Адаптивная пагинация (`.catalog-pager`, `.pager`, `.pager__btn--prev` / `.pager__btn--next`)
- Подвал `.store-footer--page`

**Переходы:**
- → `home.html` (и `#journal`, `#expert-kits`) — логотип, хлебные крошки, навигация, подвал
- → `product.html` — клик по изображению или названию любой карточки товара, мобильное меню
- → `planner.html` — навигация «Экипировка», карточка «Открыть планировщик», мобильное меню, подвал
- → `catalog.html?page=…` — пагинация и форма поиска в шапке
- → `admin/login.html` — ссылка «Панель управления» в подвале

**Отличия реализации (Phase 4, Phase 6, Phase 7, `/catalog`, `/catalog/{slug}`):**
- Поиск, фильтрация и сортировка выполняются на сервере через `<form method="get">` (`q`, `price_max`, `weight_max`, `volume_max`, `season[]`, `purpose[]`, `sort`, `page`); поверх этого `catalog-filters.js` обеспечивает мобильный drawer и плавное прогрессивное обновление HTML через `fetch` + `history.pushState` с сохранением и синхронизацией `q` (при отключённом JS работают обычные ссылки и `<noscript>` кнопка «Показать»). В Phase 6 добавлен слайдер «Объём до» (`volume_max`, по образцу «Вес до», скрывается в категориях без диапазона объёмов). В Phase 7 включены панель поиска в шапке (`.store-header__search-panel`), заголовок «Результаты по запросу «…»», чип «Поиск: …» и пустое состояние со ссылкой «Сбросить поиск».
- Для товаров с активными вариантами карточка `.product-card` показывает «от N ₽» и ссылку «Выбрать» в `/product/{slug}` вместо формы «В корзину». На всех карточках выводится кнопка сравнения `.product-card__icon-btn` (`POST /compare/add` / `/compare/remove`, без демо-атрибута `data-compare-toggle`), над ней — сердце `.product-card__icon-btn--wish` (`POST /favorites/add` / `/favorites/remove`, без демо-атрибута `data-wishlist-toggle`).
- Сезонов 4 (`spring` Весна, `summer` Лето, `autumn` Осень, `winter` Зима) вместо 3 в прототипе; назначений 4 (добавлено `roadtrip` «Автопутешествие»).
- Сортировка: `new` (Сначала новинки), `price_asc`, `price_desc`, `weight_asc`, `rating_desc` (По рейтингу, Phase 13); без «по популярности». Строка `.product-card__rating` — только у товаров с одобренными отзывами.
- Категории в сайдбаре — ссылки на `/catalog` и `/catalog/{slug}` с сохранением фильтров, поиска и сортировки; чипы — ссылки, снимающие отдельное значение.
- Блоки прототипа, не входящие в текущие фазы, не выводятся: тумблер «Только в наличии» и статус «Нет в наличии» на карточках. Плашка `.catalog-planner-cta` включена в Phase 5 и ведёт на `/planner`.

---

### Страница товара — `prototypes/product.html`

**Назначение:** детальное изучение модели снаряжения (`Рюкзак NORDWAY Traverse 65`), выбор объёма и цвета, просмотр характеристик и отзывов, добавление в корзину или быстрый заказ.

**Содержимое:**
- Шапка `.store-header--page`, поиск, мобильное меню `.mobile-nav`, хлебные крошки (`.page-breadcrumbs`)
- Двухколоночный главный блок (`.product-hero`, секция `sections/product.css`):
  - Слева: галерея (`.product-gallery.product-gallery--photo`) с 5 вертикальными миниатюрами (`[data-gallery-thumb]`), основным фото, кнопкой избранного и зума (`[data-modal-open="product-zoom-modal"]`)
  - Справа: блок покупки (`.product-buy-box.product-buy-box--page`) с `<h1>`, рейтингом, артикулом (`[data-product-sku]`), ценой со скидкой и бейджем `-11%`, кратким описанием, селектором объёма (`.size-badges`: 55/65/75 л — живой пересчёт цены, артикула и веса), селектором цвета (`.swatch-thumbs`: Хвоя, Охра, Сланец), статусом наличия, счётчиком количества (`.counter-input`), кнопками «В корзину» и «Купить в 1 клик» (`[data-modal-open="one-click-modal"]`), действием сравнения, 3 преимуществами и условиями доставки/возврата
- Полоса 6 плиток ключевых характеристик (`.spec-tiles`): объём, вес, материал, водозащита, вентиляция, рекомендуемая длительность
- Промо-баннер серии (`.series-banner.series-banner--photo`) с фоновым фото `series-traverse.webp`
- Табы (`.tabs.tabs--underline[data-tabs]`):
  - «Описание» (`.product-details-grid`): текст + список преимуществ (`.product-checklist`) слева и сводка рейтинга (`.reviews-summary`, распределение оценок, карточка отзыва `.review-card`) справа
  - «Характеристики»: двухколоночный список `.product-specs-dl`
  - «Доставка и возврат»: 3 карточки `.product-delivery-item`
  - «Отзывы (126)»: список отзывов `.product-reviews-list`
- Блок кросс-селла «С этим товаром берут» (`.products-grid`): 4 компактные карточки `.product-card.product-card--compact`
- Полоса подписки (`.newsletter-strip`) и подвал (`.store-footer--page`)
- Модальные окна (`.modal-backdrop`, `.modal`): просмотр увеличенного фото (`#product-zoom-modal`) и быстрый заказ в 1 клик (`#one-click-modal`)

**Переходы:**
- → `home.html` (и `#journal`, `#expert-kits`) — логотип, хлебные крошки, навигация, подвал
- → `catalog.html` (и `#backpacks`) — хлебные крошки, навигация, ссылка «Весь каталог», поиск
- → `planner.html` — навигация «Экипировка», ссылка «Проверить в комплекте планировщика», кнопка «Собрать комплект на базе Traverse»
- → `product.html` — карточки кросс-селла «С этим товаром берут»
- → `#product-tabs` — клик по рейтингу в блоке покупки, ссылки доставки/гарантии в подвале
- → `admin/login.html` — ссылка «Панель управления» в подвале

**Отличия реализации (Phase 1, Phase 6, Phase 7, `/product/{slug}`):**
- Данные активных вариантов передаются в `<script type="application/json" data-product-variants>`, а не через `data-*` на кнопках; `product-page.js` подбирает вариант по паре `(size_label, color_name)`, обновляет цену, скидку, артикул, вес, объём и скрытое `variant_id`, помечая недоступные сочетания `aria-disabled="true"`.
- Цвета образцов `.swatch-thumbs__preview--custom` задаются через `style="--swatch-color: …"` из `color_hex` (со светлым модификатором `--light` при высокой яркости цвета), а не фиксированными классами; пустое измерение скрывается.
- В Phase 7 включена строка `.product-buy-box__secondary-row` с формой «Сравнить модель» / «Убрать из сравнения» (и ссылкой «Перейти к сравнению» при активном состоянии).
- Блоки прототипа, не входящие в базовый функционал, не выводятся: «Купить в 1 клик», статус наличия, промо-баннер серии и кросс-селл.
- В Phase 12 включено сердце в галерее `.product-gallery__stage-action--wish` — форма `POST /favorites/add` / `/favorites/remove`; выводится и у товара без фото.
- В Phase 13 включены рейтинг под названием, сводка `.reviews-summary` и вкладка «Отзывы». Ширина полос — `--bar-value` вместо классов `--89`, `--8`…; в `.review-card` добавлена оценка автора; отзыв в сводке обрезан до 6 строк, под ним ссылка «Читать отзывы».
- В Phase 14 включён блок «С этим товаром берут» (`templates/components/related-products.tpl`); такой же блок — в `/cart`, где прототипа нет. В карточке рейтинг строкой `.product-card__rating`, кнопка корзины — форма `POST /cart/add`, у товара с вариантами — «Выбрать»; на `≤ 539px` фото слева, а не сверху.
- Без отдельного прототипа (Phase 13): форма отзыва `/account/reviews/{product_id}` на каркасе кабинета с `.rating-input` и список `/admin/reviews` (`.admin-reviews`, фильтр из `.chip`).

---

### Умный планировщик экипировки — `prototypes/planner.html`

**Назначение:** ключевой сценарий NORDWAY («Собери своё приключение») — интерактивный подбор комплекта снаряжения под параметры маршрута с расчётом веса, бюджета, проверкой обязательных категорий и чек-листом готовности.

**Содержимое:**
- Шапка `.store-header--page`, мобильное меню `.mobile-nav`, хлебные крошки, заголовок `<h1>Собери своё приключение</h1>` (`.planner-header`)
- Двухколоночная рабочая область (`.planner-workspace`, секция `sections/planner.css`):
  - Левая колонка (`.planner-sidebar-col`):
    - Форма параметров путешествия (`.planner-form`, `[data-planner-form]`): фото-обложка `.planner-form__cover--photo`, радио-пилюли типа путешествия и сезона (`.planner-pill`), радио-кнопки опыта (`.control`), ползунок длительности (`2–14 дн.`), пилюли числа участников, ползунок бюджета (`30 000–150 000 ₽`), кнопка «Пересчитать комплект»
    - Чек-лист готовности (`.kit-checklist`): прогресс-бар (`.kit-checklist__progress-track`), 5 пунктов с весом (`[data-checklist-item]`), кнопки «Печать / PDF» и «Скопировать ссылку»
  - Правая колонка (`.planner-main-col`):
    - Персональная комплектация (`.kit-config`): строка чипов текущих параметров (`[data-kit-params-chips]`), предупреждения `.alert--warning` (недостающий обязательный компонент) и `.alert--error` (превышение бюджета), сводка из 3 метрик (`.kit-config__summary`: стоимость к покупке, общий вес, статус бюджета), полоса разбивки веса по 4 категориям (`.kit-config__breakdown`, `.kit-config__legend`)
    - Группы позиций комплекта (`.kit-config__group`, `.kit-config__item--media`): фото, категория, название, характеристики, цена, чекбокс «Уже есть» (`[data-owned-toggle]` — исключает из суммы покупки, оставляя вес), кнопка «Заменить» (`[data-modal-open="alt-picker-modal"]`)
    - Пунктирный слот обязательной отсутствующей категории (`.kit-config__item--missing`) с кнопкой «Добавить в комплект» (`[data-kit-add-missing]`)
    - Футер комплекта (`.kit-config__footer`): «Сохранить проект» и «Добавить комплект в корзину (N)»
- Модальное окно выбора альтернативного товара (`#alt-picker-modal`, `.alt-picker-list`, `.alt-picker-item`)
- Компактный подвал `.store-footer--page`

**Переходы:**
- → `home.html` (и `#journal`) — логотип, хлебные крошки, мобильное меню, подвал
- → `catalog.html` — навигация «Каталог», мобильное меню, подвал
- → `product.html` — мобильное меню
- → `admin/login.html` — ссылка «Админ-панель» в подвале

**Отличия реализации (Phase 5, `/planner`):**
- Форма параметров отправляется нативным `GET /planner` (кнопка «Пересчитать комплект» — submit); типы путешествий берутся из `PRODUCT_PURPOSES` (`roadtrip` вместо `overland` из прототипа), сезоны — из `PRODUCT_SEASONS`.
- Подбор комплекта, расчёт начальных итогов и альтернатив выполняются на сервере (`app/services/planner.php`) по правилам `planner_rules` из админки `/admin/planner`.
- Группы `.kit-config__group` строятся динамически по обязательным категориям из правил, названия позиций ведут на `/product/{slug}`; для категории без кандидатов слот `.kit-config__item--missing` содержит ссылку в `/catalog/{slug}?season[]=…&purpose[]=…` вместо кнопки `[data-kit-add-missing]`; при отсутствии правил для пары выводится пустое состояние со ссылкой в `/catalog`.
- Альтернативы для `#alt-picker-modal` рендерятся сервером в `<template data-slot-alternatives="…">` на каждый слот; `gear-planner.js` фильтрует текущий товар, обновляет позицию, итоги, статус бюджета и скрытые поля `product_id[]` формы `POST /cart/add-kit`.
- Блоки прототипа, не входящие в текущую версию, не выводятся: чек-лист готовности (`.kit-checklist`) и разбивка веса (`.kit-config__breakdown`, `.kit-config__legend`).
- В Phase 11 включены кнопка «Сохранить проект» (`[data-kit-save-trip]`) в `.kit-config__footer` (скрыта для администратора), модальное окно `#save-trip-modal` (`.planner-save-form`, выбор «Обновить текущий проект» / «Сохранить как новый» при открытом `?trip`), режимы `/planner?trip={id}` (пересчёт параметров без изменения состава, строка `.kit-config__item--unavailable` «Больше не продаётся» для снятых с публикации товаров) и `/planner?draft=1` (возврат гостя после входа/регистрации с автооткрытием заполненного окна).

---

### Сравнение товаров — без отдельного HTML-прототипа (Phase 7, `/compare`)

**Назначение:** сопоставление до 4 выбранных моделей снаряжения (из аккаунта покупателя или сессии гостя) по цене, категории, весу, объёму, материалу, водозащите, сезонности и назначению с подсветкой отличий и переходом к покупке.

**Основа вёрстки:** компонент `product_comparison_table` из `prototypes/ui/app-components.html` (`#product-comparison-table`: `.table-scroll`, `.table.comparison-table`, `.comparison-table__diff`, `.toggle`) в каркасе `.store-header--page` / `.page-breadcrumbs` / `.store-footer--page`, пустое состояние `.catalog-empty` и секционные стили `public/assets/css/sections/compare.css`.

**Переходы:**
- → `/product/{slug}` — фото, название модели, кнопка «Выбрать» для товаров с вариантами
- → `POST /cart/add` (возврат на `/compare`) — кнопка «В корзину» для простых товаров
- → `POST /compare/remove`, `POST /compare/clear` — удаление модели и очистка списка
- → `/catalog` — ссылка в пустом состоянии и кнопка «Добавить модель из каталога» при `< 4` товарах

---

### Избранное — без отдельного HTML-прототипа (Phase 12, `/favorites`)

**Назначение:** товары, отложенные покупателем или гостем, новые сверху.

**Основа вёрстки:** каркас `.store-header--page` / `.page-breadcrumbs` / `.store-footer--page`, заголовок `.favorites-head` по образцу `.compare-head`, сетка `.products-grid`, карточки `templates/components/product-card.tpl`, пустое состояние `.catalog-empty`, стили `public/assets/css/sections/favorites.css`.

**Переходы:**
- → `/product/{slug}` — фото, название, кнопка «Выбрать» для товаров с вариантами
- → `POST /cart/add`, `POST /favorites/remove` (возврат на `/favorites`)
- → `/catalog` — ссылка в пустом состоянии

---

### Единый вход, регистрация, восстановление пароля и личный кабинет (Phase 8)

- **`/login`, `/register`, `/forgot-password`, `/reset-password/{token}`**: перенесены в публичную часть (`templates/pages/auth/*.tpl`), используют двухколоночный split-screen макет из `prototypes/admin/login.html` (`.admin-auth-page`, `.admin-auth-visual` с `hero-camp.webp` на `≥ 900px`, `.admin-auth-main`, `.admin-auth-box`, `.auth-card`), адаптированный универсально для покупателей и администратора (без нефункционального чекбокса «Запомнить на этом устройстве» и ссылки «Дизайн-система», без `data-admin-login-form`, с переходом на витрину «Вернуться на витрину магазина» и ссылками входа/регистрации/восстановления).
- **`/account`, `/account/orders/{number}`, `/account/trips`, `/account/profile`, `/account/password`**: без отдельного прототипа — собираются из компонентов дизайн-системы (`.avatar`, `.table.account-orders-table`, `.saved-trip-card`, `.empty-state`, `.cart-item.account-order-item`, `.order-summary`, `.card`, `.badge`, `.chip`, `.catalog-planner-cta`) и секционных стилей `public/assets/css/sections/account.css`: общая карточка покупателя `.account-pass` (`templates/components/account-pass.tpl`, 4 пункта меню со счётчиками заказов и проектов; на `≤ 959px` — 4 колонки, на `≤ 479px` — 2×2), раздел «Мои проекты» (`/account/trips`, `templates/pages/account/trips.tpl` + `templates/components/saved-trip-card.tpl`), блок готовности к быстрому заказу `.account-route` на `/account/profile`.

---

## Страницы админки

### Вход в админ-панель — `prototypes/admin/login.html` (в реализации используется как универсальный split-screen макет для `/login`, `/register`, `/forgot-password`, `/reset-password`)

**Назначение:** аутентификация администратора магазина NORDWAY.

**Содержимое:**
- Двухколоночный экран (`.admin-auth-page`, блок `blocks/admin-shell.css`):
  - Слева (на десктопе `≥ 900px`): брендовая фото-панель `.admin-auth-visual` с логотипом и описанием системы
  - Справа (`.admin-auth-main`, `.admin-auth-box`): логотип, переключатель темы (`[data-theme-toggle]`), карточка авторизации `.auth-card` с `<h1>Вход в админ-панель</h1>`, блоком ошибки `.alert--error[data-login-error]`, полями e-mail и пароля (`.password-field` с SVG-переключателем «глазик» `[data-password-toggle="admin-password"]`), чекбоксом «Запомнить на этом устройстве», ссылкой «Забыли пароль?» (toast) и кнопкой «Войти в панель»

**Переходы:**
- → `dashboard.html` — отправка формы входа (`form action="dashboard.html"`, `[data-admin-login-form]`)
- → `../home.html` — логотип, ссылка «Вернуться на витрину магазина»
- → `../ui/ui.html` — ссылка «Дизайн-система»

---

### Дашборд — `prototypes/admin/dashboard.html`

**Назначение:** оперативная сводка по магазину: выручка, заказы, статистика сборок планировщика и товары с низким остатком.

**Содержимое:**
- Каркас админки (`.admin-shell`): тёмно-хвойный боковой сайдбар `.admin-sidebar` (на `≤ 1024px` — плавный выдвижной drawer с подложкой `.admin-sidebar__backdrop`), липкая верхняя панель `.admin-topbar` с аватаром администратора и переключателем темы
- Шапка страницы (`.admin-page-head`): `<h1>Сводка магазина</h1>`, кнопки «Все товары» и «Добавить товар»
- Сетка 4 KPI-карточек (`.admin-kpi-grid`, `.admin-kpi`): Выручка за 30 дней, Заказы в обработке, Собранные комплекты, Малый остаток
- Двухколоночная рабочая сетка (`.admin-dashboard-grid`):
  - Слева: панель «Последние заказы» (`.admin-panel#recent-orders`) с адаптивной таблицей `.table.admin-orders-table` (на `> 768px` — таблица 5 колонок, на `320px–768px` — карточки заказов без горизонтальной прокрутки)
  - Справа: панель «Требуют пополнения» (`.admin-list` с остатками и бейджами) и панель «Популярные запросы планировщика» (`.admin-list` со счётчиками сборок)

**Переходы:**
- → `products.html` — сайдбар «Товары», кнопка «Все товары», ссылка «К каталогу»
- → `product-form.html` — сайдбар «Добавить товар», кнопка «Добавить товар», названия товаров в списке «Требуют пополнения»
- → `#recent-orders` — пункт сайдбара «Заказы»
- → `../planner.html` — пункт сайдбара «Правила комплектов»
- → `../home.html` (и `#journal`) — пункты сайдбара «Статьи журнала» и «Открыть витрину»
- → `login.html` — пункт сайдбара «Выйти из панели»

---

### Список товаров — `prototypes/admin/products.html`

**Назначение:** просмотр, поиск, фильтрация и управление товарами каталога (CRUD).

**Содержимое:**
- Каркас админки `.admin-shell` (`.admin-sidebar`, `.admin-topbar`)
- Шапка страницы (`.admin-page-head`): `<h1>Товары каталога</h1>`, живой счётчик показанных строк (`[data-admin-products-count]`), кнопка «Добавить товар»
- Рабочая панель (`.admin-panel`):
  - Панель фильтров (`.admin-toolbar`): поиск по названию/артикулу (`[data-admin-search]`), фильтр по категории (`[data-admin-category]`), фильтр по статусу наличия (`[data-admin-status]`), кнопка «Сбросить»
  - Адаптивная таблица товаров (`.table.admin-products-table`, 7 демонстрационных позиций): массовый выбор (`[data-select-all]` / `[data-row-check]`), превью + название + SKU (`.admin-product-cell`), категория, вес, цена, остаток, бейдж статуса, действия «Изменить» и «Удалить». На `> 1280px` — компактная таблица с однострочными числами и кнопками `32px`; на `320px–1280px` — сетка карточек (2 колонки на `640px–1280px`, 1 колонка на `320px–639px`) без горизонтальной прокрутки
  - Пагинация (`.catalog-pager`, `.pager`)

**Переходы:**
- → `dashboard.html` (и `#recent-orders`) — логотип, сайдбар «Дашборд» и «Заказы»
- → `product-form.html` — сайдбар и кнопка «Добавить товар», названия товаров, кнопки «Изменить»
- → `products.html?page=…` — пагинация
- → `../catalog.html` — пункт сайдбара «Открыть каталог на сайте»
- → `login.html` — пункт сайдбара «Выйти из панели»

---

### Форма редактирования товара — `prototypes/admin/product-form.html`

**Назначение:** создание и редактирование карточки товара, его outdoor-характеристик, модификаций по объёму/цвету, галереи и правил участия в умном планировщике.

**Содержимое:**
- Каркас админки `.admin-shell` (`.admin-sidebar`, `.admin-topbar`)
- Форма (`.admin-form[data-admin-product-form]`):
  - Шапка формы (`.admin-page-head`): `<h1>Рюкзак NORDWAY Traverse 65</h1>`, артикул и дата обновления, кнопки «Отмена», «Предпросмотр», «Сохранить изменения»
  - Двухколоночная сетка (`.admin-form-layout`):
    - Левая колонка:
      - «Основная информация»: название, slug (`.input--mono`), категория, краткое описание
      - «Outdoor-характеристики» (`.admin-field-grid--three` + `.admin-field-grid`): вес (г), объём (л), водозащита (мм), материал, рекомендуемая длительность
      - «Модификации и остатки» (`.admin-variant-list`, `.admin-variant-row`): 3 строки вариантов (55/65/75 л) с динамическим добавлением (`<template id="variant-row-template">`, `[data-variant-add]`) и удалением (`[data-variant-remove]`)
      - «Фотографии товара»: сетка превью (`.admin-gallery-grid`, `.admin-gallery-thumb`) и зона загрузки (`.file-dropzone`)
    - Правая колонка:
      - «Публикация и цена»: статус публикации, базовая и старая цена, тумблер «Показывать в блоке «Готовы к испытаниям»»
      - «Правила умного планировщика»: чекбоксы типов путешествий и сезонов (`.admin-check-grid`), селект роли в комплекте (обязательная / рекомендованная / опциональная)

**Переходы:**
- → `dashboard.html` — логотип, сайдбар «Дашборд»
- → `products.html` — сайдбар «Товары», ссылка в топбаре «Товары / Редактирование», кнопка «Отмена»
- → `../product.html` — кнопка «Предпросмотр», пункт сайдбара «Смотреть карточку на сайте»
- → `login.html` — пункт сайдбара «Выйти из панели»

**Отличия реализации (Phase 1, Phase 4, Phase 6, `/admin/products/create`, `/admin/products/{id}/edit`):**
- В блоке «Варианты товара» вместо поля «Остаток» выводятся поля: объём/размер, цвет, цвет HEX, артикул, цена, старая цена, вес (г), объём (л) и статус «Активен / Отключён»; поля внутри `.admin-variant-row` скомпонованы по сеткам `.admin-field-grid--three` с подвалом `.admin-variant-row__footer` и кнопкой «Удалить» (удаление доступно вплоть до последней строки).
- При наличии активных вариантов у поля базовой цены товара выводится подсказка «Считается по вариантам (минимальная активная цена)».
- Роль в планировщике не задаётся в форме товара — обязательные категории управляются в `/admin/planner`.

---

## Страницы дизайн-системы

- **`prototypes/ui/ui.html`** — витрина визуальных токенов (светлая и тёмная палитра, продуктовые статусы, типографика, отступы, радиусы, тени, переходы).
- **`prototypes/ui/general.html`** — витрина 17 универсальных UI-элементов (типографика, кнопки, поля ввода, специальные контролы, бейджи/чипы, иконки, разделители, аватары, тултипы, модалки, уведомления/тосты, пагинация, хлебные крошки, табы, аккордеон, скелетоны, формы авторизации).
- **`prototypes/ui/app-components.html`** — витрина всех 23 доменных компонентов приложения из `.docs/design/system/app-components.json`.

---

## Переиспользуемые компоненты

### Основные блоки дизайн-системы и прототипов (`public/assets/css/blocks/`)

- **Кнопки** (`blocks/button.css`) — `.btn` с типами `--primary`, `--dark`, `--secondary`, `--ghost`, `--danger`, `--link`, размерами `--sm`/`--md`/`--lg` и модификаторами `--full`, `--icon`, `--circle-arrow`; используется на всех страницах витрины и админки.
- **Поля ввода и контролы** (`blocks/input.css`) — `.field`, `.input`, `.input--mono`, `.input-icon-wrap`, `.select`, `.control` (чекбокс/радио), `.toggle`, `.range-field`/`.range-slider`, `.counter-input`, `.file-dropzone`, `.color-dots`, `.swatch-thumbs`, `.size-badges`; используется в `home.html`, `catalog.html`, `product.html`, `planner.html`, `admin/*` и `ui/general.html`.
- **Карточки** (`blocks/card.css`) — `.card`, `.category-card`, `.activity-card`, `.product-card` (`--compact`, `--horizontal`, `--out-of-stock`), `.rating-stars`, `.expert-kit-card`, `.journal-card`, `.saved-trip-card`; используется в `home.html`, `catalog.html`, `product.html` и `ui/app-components.html`.
- **Бейджи, чипы, счётчики, аватары и иконки** (`blocks/badge.css`) — `.badge` (`--sale`, `--new`, `--hit`, `--out-of-stock`, `--success`, `--warning`, `--error`, `--info`), `.chip`, `.counter-badge`, `.icon` (`--xs`…`--xl`), `.avatar`, `.divider`, `.tooltip`, `.skeleton`; используется на всех страницах.
- **Навигация, табы, пагинация и шапка/футер витрины** (`blocks/nav.css`) — `.breadcrumbs`, `.tabs` (`--underline`, `--pills`), `.accordion`, `.pager` (`--prev`/`--next` на мобильных), `.auth-card`, `.brand-logo`, `.store-header`, `.store-footer`; используется на всех публичных страницах, в `admin/login.html`, `admin/products.html` и `ui/*`.
- **Каркас публичных страниц** (`blocks/store-shell.css`) — `.store-header--page` с выпадающими меню и поиском, плавное мобильное меню `.mobile-nav`, секции `.store-section`, полоса подписки `.newsletter-strip`, полноширинный футер `.store-footer--page`, `.page-breadcrumbs`; используется в `home.html`, `catalog.html`, `product.html`, `planner.html`.
- **Каркас и компоненты админ-панели** (`blocks/admin-shell.css`) — `.admin-shell`, `.admin-sidebar`, `.admin-topbar`, `.admin-main`, `.admin-page-head`, `.admin-kpi-grid`/`.admin-kpi`, `.admin-panel`, `.admin-toolbar`, `.admin-product-cell`, `.admin-orders-table` (карточки `≤ 768px`), `.admin-products-table` (карточки `≤ 1280px`), `.admin-form-layout`, `.admin-variant-row`, `.admin-gallery-grid`, `.admin-auth-page`; используется во всех 4 страницах `prototypes/admin/`.
- **Доменные компоненты приложения** (`blocks/app-components.css`) — `.product-gallery`, `.product-buy-box`, `.spec-tiles`, `.planner-widget`, `.planner-form`, `.kit-config`, `.kit-checklist`, `.catalog-filters`, `.reviews-summary`, `.review-card`, `.cart-item`, `.order-summary`, `.newsletter-banner`, `.comparison-table`; используется в `home.html`, `catalog.html`, `product.html`, `planner.html` и `ui/app-components.html`.
- **Таблицы** (`blocks/table.css`) — базовая таблица `.table` и обёртка `.table-scroll`; используется в `admin/dashboard.html`, `admin/products.html` и системных разделах админки.
- **Модальные окна** (`blocks/modal.css`) — `.modal-backdrop` и `.modal` (`--sm`, `--md`, `--lg`, `--full`) с плавной анимацией и размытием фона; используется в `product.html` (зум фото, быстрый заказ), `planner.html` (подбор альтернативы) и `ui/general.html`.
- **Уведомления и тосты** (`blocks/alert.css`) — `.alert` (`--success`, `--warning`, `--error`, `--info`) и `.toast-stack`/`.toast`; flash-уведомления после действий выводятся плавающим слоем `.flash-stack` (`blocks/flash-stack.css`, компоненты `templates/components/flash-stack.tpl` и `templates/admin/components/flash-stack.tpl`); используется в `planner.html`, `admin/login.html`, во всех интерактивных действиях через `notify.js` и в `ui/general.html`.
- **Поле пароля с «глазиком»** (`blocks/password-field.css`) — `.password-field`, `.password-field__input`, `.password-field__toggle`, `.password-field__icon`; используется в `admin/login.html` и системной авторизации админки.
- **Витрина дизайн-системы** (`blocks/ds-layout.css`, `blocks/ds-sidebar.css`, `blocks/ds-showcase.css`) — каркас и сайдбар страниц `prototypes/ui/*`.

### Базовые инфраструктурные блоки шаблона (`public/assets/css/blocks/`)

Используются в базовых и служебных модулях движка (файловый менеджер, бэкапы, журнал ошибок, SMTP, требования сервера, статические страницы, эталонный блог):
- `back-link.css` (`.back-link`), `backup-table.css` (`.backup-table`), `check-group.css` (`.check-group`), `copy-field.css` (`.copy-field`), `empty-state.css` (`.empty-state`), `file-card.css` (`.file-card`), `file-filter.css` (`.file-filter`), `file-input.css` (`.file-input`), `file-table.css` (`.file-table`), `file-thumb.css` (`.file-thumb`), `file-toolbar.css` (`.file-toolbar`), `form.css` (`.form`, `.inline-form`), `image-field.css` (`.image-field`), `log-entry.css` (`.log-entry`), `log-filter.css` (`.log-filter`), `log-table.css` (`.log-table`), `meta-list.css` (`.meta-list`), `page-list.css` (`.page-list`), `pagination.css` (`.pagination`), `post.css` (`.post`), `post-list.css` (`.post-list`), `presets.css` (`.presets`), `requirement-table.css` (`.requirement-table`), `site-footer.css` (`.site-footer`), `site-header.css` (`.site-header`), `status.css` (`.status`), `theme-toggle.css` (`.theme-toggle`), `toggle-field.css` (`.toggle-field`), `usage-list.css` (`.usage-list`).

### Секционные стили страниц (`public/assets/css/sections/`)

- `hero.css` — базовые стили `.hero-banner` и `.series-banner`
- `home.css` — секции `prototypes/home.html` (`.home-hero` 100vh с кроссфейдом, `.home-categories`, `.home-activities`, `.products-grid`, `.home-kits`, `.home-journal`)
- `catalog.css` — секции `prototypes/catalog.html` (`.catalog-hero`, `.catalog-layout`, `.catalog-sidebar`, `.catalog-toolbar`, `.catalog-grid`, `.catalog-empty`)
- `product.css` — секции `prototypes/product.html` (`.product-hero`, `.series-banner--photo`, `.product-details-grid`, `.product-specs-dl`, `.product-delivery-grid`)
- `planner.css` — секции `prototypes/planner.html` (`.planner-workspace`, `.planner-pill`, `.kit-config__legend`, `.kit-config__item--media`, `.alt-picker-list`)
- `compare.css` — секция страницы сравнения `/compare` (`.compare-page`, `.compare-head`, `.compare-board`, `.compare-table`, `.compare-product`) и активные состояния кнопок сравнения на карточках и в `.product-buy-box__secondary-row`
- `favorites.css` — страница избранного `/favorites` (`.favorites-page`, `.favorites-head`), заливка сердца `.product-card__icon-btn--wish[aria-pressed="true"]` и сердце в шапке `.store-header__action-favorites`
- `account.css` — доработки auth-форм в split-screen макете (`.auth-card__bottom`, `.auth-card__back-link`) и секции личного кабинета покупателя (`.account-layout`, `.account-pass`, `.account-main`, `.account-route`, `.account-panel`, `.account-profile-form`, `.account-facts`, `.account-orders-table`, `.account-order-layout`, `.account-form-card`)

---

## Интерактивные JS-модули (`public/assets/js/modules/`)

Все модули подключаются и инициализируются в `public/assets/js/main.js` внутри `DOMContentLoaded` и привязываются к `data-*`-атрибутам:

- `notify.js` (`initNotify`, `notify`) — всплывающие toast-уведомления с `aria-live="polite"`.
- `theme-toggle.js` (`initThemeToggle`) — переключение светлой/тёмной темы (`.dark-mode` на `<html>`, `[data-theme-toggle]`).
- `store-nav.js` (`initStoreNav`) — закрытие полосы доставки (`[data-bar-close]`), дропдауны шапки (`[data-dropdown-toggle]`), поиск (`[data-search-toggle]`), плавное мобильное меню (`[data-mobile-nav-open]`).
- `hero-slider.js` (`initHeroSlider`) — плавный кроссфейд слайдов Hero (`[data-hero-slider]`) по точкам, стрелкам клавиатуры и с автосменой.
- `store-actions.js` (`initStoreActions`) — добавление в корзину (`[data-add-to-cart]`), избранное (`[data-wishlist-toggle]`), сравнение (`[data-compare-toggle]`), форма подписки (`[data-newsletter-form]`).
- `catalog-filters.js` (`initCatalogFilters`) — мобильный drawer фильтров и плавное прогрессивное обновление каталога через `fetch` + `history.pushState` при изменении фильтров, сортировки, категорий, чипов и пагинации с сохранением `q` (`[data-catalog]`, `[data-catalog-form]`, `[data-catalog-results]`, `[data-catalog-link]`, `[data-filter-search]`).
- `compare-table.js` (`initCompareTable`) — переключатель «Показать только отличия» (`[data-compare-diff-toggle]`) на `/compare`: скрывает строки без `.comparison-table__diff` и показывает уведомление `[data-compare-no-diff]`, если все параметры совпадают.
- `product-page.js` (`initProductPage`) — миниатюры галереи и зум, переключение объёма/размера и цвета по JSON (`[data-product-variants]`) с пересчётом цены, скидки, артикула, веса, объёма и `variant_id` и блокировкой недоступных сочетаний (`aria-disabled="true"`), форма «Купить в 1 клик» в прототипе `product.html`.
- `gear-planner.js` (`initGearPlanner`) — пересчёт стоимости, веса и статуса бюджета по серверным данным, отметка «Уже есть», подстановка альтернатив из серверных `<template data-slot-alternatives>` в `#alt-picker-modal` и синхронизация скрытых `product_id[]` формы `POST /cart/add-kit` на `/planner` (`[data-planner]`).
- `admin-ui.js` (`initAdminUi`) — мобильный сайдбар админки, поиск/фильтрация и массовый выбор товаров в `admin/products.html`, добавление (с генерацией уникальных `id`/`for`) и удаление любых строк вариантов в форме товара (`/admin/products/create`, `/admin/products/{id}/edit`), демо-валидация форм прототипов.
- `modal.js` (`initModal`), `tabs.js` (`initTabs`), `accordion.js` (`initAccordion`), `ui-controls.js` (`initUiControls`), `password-toggle.js` (`initPasswordToggle`), `ds-sidebar.js` (`initDsSidebar`) — общие интерактивные контролы дизайн-системы.
