<?php
require_once ROOT . 'app/services/cart.php';
require_once ROOT . 'app/services/compare.php';
require_once ROOT . 'app/services/favorites.php';

$publicPath           = trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$publicSection        = explode('/', $publicPath)[0] ?? '';
$isCatalogNav         = in_array($publicSection, ['catalog', 'product'], true);
$isPlannerNav         = in_array($publicSection, ['planner', 'compare'], true);
$isProfileNav         = in_array($publicSection, ['account', 'login', 'register', 'forgot-password', 'reset-password'], true);
$cartCount            = getCartTotalCount();
$compareCount         = getCompareCount();
$favoritesCount       = getFavoritesCount();
$navCategories        = getStoreNavCategories();
$totalPublishedCount  = getStorePublishedProductsCount();
$hasAvailableKits     = hasStoreAvailableKits();
$profileLink          = getProfileLink();
$headerSearchQuery    = isset($searchQuery) && is_string($searchQuery)
	? $searchQuery
	: (isset($_GET['q']) && is_scalar($_GET['q']) ? trim((string)$_GET['q']) : '');
$flashSuccess         = getFlash('success');
$flashError           = getFlash('error');
?>
<header class="store-header store-header--page">
	<div class="store-header__bar" data-announcement-bar>
		<div class="container store-header__bar-inner">
			<span class="store-header__bar-text">
				<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
					<path d="M1 3h15v13H1zM16 8h4l3 3v5h-7V8z"></path>
					<circle cx="5.5" cy="18.5" r="2.5"></circle>
					<circle cx="18.5" cy="18.5" r="2.5"></circle>
				</svg>
				<span>Бесплатная доставка по всей России при заказе от 5 000 ₽</span>
			</span>
			<button class="store-header__icon-action" type="button" data-bar-close aria-label="Скрыть полосу доставки">
				<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
					<path d="M18 6L6 18M6 6l12 12"></path>
				</svg>
			</button>
		</div>
	</div>

	<div class="store-header__main">
		<div class="container store-header__inner">
			<a class="brand-logo" href="<?= HOST ?>"<?= $publicSection === '' ? ' aria-current="page"' : '' ?>>
				<svg class="icon icon--lg" viewBox="0 0 32 24" fill="none" aria-hidden="true" focusable="false">
					<path d="M2 21L11 5l6 9 4-6 9 13" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"></path>
					<path d="M8.5 9.5L11 5l3 4.5" stroke="#D87936" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"></path>
				</svg>
				<span>NORDWAY</span>
			</a>

			<nav aria-label="Основная навигация">
				<ul class="store-header__nav-list">
					<li class="store-header__nav-item" data-dropdown>
						<button class="store-header__nav-trigger<?= $isCatalogNav ? ' is-current' : '' ?>" type="button" data-dropdown-toggle aria-expanded="false" aria-controls="nav-catalog-menu">
							<span>Каталог</span>
							<svg class="store-header__nav-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
								<path d="M6 9l6 6 6-6"></path>
							</svg>
						</button>
						<div class="store-header__dropdown" id="nav-catalog-menu" hidden>
							<a class="store-header__dropdown-link" href="<?= HOST ?>catalog">
								<span>Весь каталог</span>
								<span class="store-header__dropdown-meta"><?= (int)$totalPublishedCount ?></span>
							</a>
							<?php foreach ($navCategories as $navCategory): ?>
								<a class="store-header__dropdown-link" href="<?= HOST ?>catalog/<?= e((string)$navCategory['slug']) ?>">
									<span><?= e((string)$navCategory['name']) ?></span>
									<span class="store-header__dropdown-meta"><?= (int)$navCategory['published_count'] ?></span>
								</a>
							<?php endforeach; ?>
						</div>
					</li>

					<li class="store-header__nav-item" data-dropdown>
						<button class="store-header__nav-trigger<?= $isPlannerNav ? ' is-current' : '' ?>" type="button" data-dropdown-toggle aria-expanded="false" aria-controls="nav-planner-menu">
							<span>Экипировка</span>
							<svg class="store-header__nav-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
								<path d="M6 9l6 6 6-6"></path>
							</svg>
						</button>
						<div class="store-header__dropdown" id="nav-planner-menu" hidden>
							<a class="store-header__dropdown-link" href="<?= HOST ?>planner">
								<span>Умный планировщик</span>
							</a>
							<?php if ($hasAvailableKits): ?>
								<a class="store-header__dropdown-link" href="<?= HOST ?>#expert-kits">
									<span>Готовые комплекты</span>
								</a>
							<?php endif; ?>
							<a class="store-header__dropdown-link" href="<?= HOST ?>#activities">
								<span>Подбор по маршруту</span>
							</a>
							<a class="store-header__dropdown-link" href="<?= HOST ?>compare">
								<span>Сравнение</span>
								<?php if ($compareCount > 0): ?>
									<span class="store-header__dropdown-meta"><?= (int)$compareCount ?></span>
								<?php endif; ?>
							</a>
						</div>
					</li>
					<li class="store-header__nav-item">
						<a class="store-header__nav-link" href="<?= HOST ?>journal"<?= $publicSection === 'journal' ? ' aria-current="page"' : '' ?>>Журнал</a>
					</li>
				</ul>
			</nav>

			<div class="store-header__actions">
				<button class="store-header__icon-action" type="button" data-search-toggle aria-expanded="false" aria-controls="catalog-search-panel" aria-label="Поиск по каталогу">
					<svg class="icon icon--md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
						<circle cx="11" cy="11" r="7"></circle>
						<path d="M20 20l-3.5-3.5"></path>
					</svg>
				</button>

				<button class="store-header__icon-action store-header__action-desktop" type="button" data-theme-toggle aria-label="Переключить светлую и тёмную тему">
					<svg class="theme-toggle__icon theme-toggle__icon--moon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
						<path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5Z"></path>
					</svg>
					<svg class="theme-toggle__icon theme-toggle__icon--sun" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
						<circle cx="12" cy="12" r="4"></circle>
						<path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"></path>
					</svg>
				</button>

				<a class="store-header__icon-action store-header__action-desktop store-header__action-favorites"
					href="<?= HOST ?>favorites"
					aria-label="Избранное<?= $favoritesCount > 0 ? ', товаров: ' . (int)$favoritesCount : '' ?>"<?= $publicSection === 'favorites' ? ' aria-current="page"' : '' ?>>
					<svg class="icon icon--md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
						<path d="M12 20.5s-7-4.5-9-8.5C1.5 9 3.5 5.5 7 5.5c2 0 3.7 1.1 5 2.8 1.3-1.7 3-2.8 5-2.8 3.5 0 5.5 3.5 4 6.5-2 4-9 8.5-9 8.5z"></path>
					</svg>
					<?php if ($favoritesCount > 0): ?>
						<span class="counter-badge store-header__badge<?= $favoritesCount > 99 ? ' store-header__badge--wide' : '' ?>"><?= (int)$favoritesCount ?></span>
					<?php endif; ?>
				</a>

				<a class="store-header__icon-action store-header__action-desktop"
					href="<?= HOST ?>compare"
					aria-label="Сравнение<?= $compareCount > 0 ? ', товаров: ' . (int)$compareCount : '' ?>"<?= $publicSection === 'compare' ? ' aria-current="page"' : '' ?>>
					<svg class="icon icon--md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
						<path d="M18 20V10M12 20V4M6 20v-6"></path>
					</svg>
					<?php if ($compareCount > 0): ?>
						<span class="counter-badge store-header__badge"><?= (int)$compareCount ?></span>
					<?php endif; ?>
				</a>

				<a class="store-header__icon-action"
					href="<?= e($profileLink['url']) ?>"
					aria-label="<?= e($profileLink['label']) ?>"<?= $isProfileNav ? ' aria-current="page"' : '' ?>>
					<svg class="icon icon--md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
						<circle cx="12" cy="8" r="4"></circle>
						<path d="M4 20c1.6-3.8 4.4-5.5 8-5.5s6.4 1.7 8 5.5"></path>
					</svg>
				</a>

				<a class="store-header__icon-action"
					href="<?= HOST ?>cart"
					aria-label="Корзина<?= $cartCount > 0 ? ', товаров: ' . (int)$cartCount : '' ?>"<?= $publicSection === 'cart' ? ' aria-current="page"' : '' ?>>
					<svg class="icon icon--md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
						<circle cx="9" cy="20" r="1.5"></circle>
						<circle cx="17" cy="20" r="1.5"></circle>
						<path d="M3 4h2l2.4 11.2a1 1 0 0 0 1 .8h9.6a1 1 0 0 0 1-.8L21 8H7"></path>
					</svg>
					<?php if ($cartCount > 0): ?>
						<span class="counter-badge store-header__badge"><?= (int)$cartCount ?></span>
					<?php endif; ?>
				</a>

				<button class="store-header__icon-action store-header__burger" type="button" data-mobile-nav-open aria-expanded="false" aria-controls="mobile-nav-drawer" aria-label="Открыть меню навигации">
					<svg class="icon icon--md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false">
						<path d="M4 7h16M4 12h16M4 17h16"></path>
					</svg>
				</button>
			</div>
		</div>
	</div>

	<div class="store-header__search-panel" id="catalog-search-panel" data-search-panel hidden>
		<div class="container">
			<form class="store-header__search-form" action="<?= HOST ?>catalog" method="get" role="search">
				<div class="store-header__search-field input-icon-wrap">
					<label class="sr-only" for="catalog-search-input">Поиск снаряжения</label>
					<svg class="input-icon-wrap__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
						<circle cx="11" cy="11" r="7"></circle>
						<path d="M20 20l-3.5-3.5"></path>
					</svg>
					<input class="input" id="catalog-search-input" type="search" name="q" value="<?= e($headerSearchQuery) ?>" placeholder="Например: палатка 2 места, рюкзак 65 л, ботинки…" data-search-input>
				</div>
				<button class="btn btn--primary" type="submit">Найти</button>
				<button class="store-header__icon-action" type="button" data-search-close aria-label="Закрыть поиск">
					<svg class="icon icon--md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
						<path d="M18 6L6 18M6 6l12 12"></path>
					</svg>
				</button>
			</form>
		</div>
	</div>
</header>

<div class="mobile-nav" id="mobile-nav-drawer" data-mobile-nav hidden>
	<div class="mobile-nav__panel" role="dialog" aria-modal="true" aria-label="Мобильное меню">
		<div class="mobile-nav__head">
			<span class="brand-logo">NORDWAY</span>
			<button class="store-header__icon-action" type="button" data-mobile-nav-close aria-label="Закрыть меню">
				<svg class="icon icon--md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
					<path d="M18 6L6 18M6 6l12 12"></path>
				</svg>
			</button>
		</div>
		<nav aria-label="Разделы сайта">
			<ul class="mobile-nav__list">
				<li><a class="mobile-nav__link" href="<?= HOST ?>"<?= $publicSection === '' ? ' aria-current="page"' : '' ?>>Главная</a></li>
				<li><a class="mobile-nav__link" href="<?= HOST ?>catalog"<?= $isCatalogNav ? ' aria-current="page"' : '' ?>>Каталог</a></li>
				<li><a class="mobile-nav__link" href="<?= HOST ?>planner"<?= $publicSection === 'planner' ? ' aria-current="page"' : '' ?>>Умный планировщик</a></li>
				<?php if ($hasAvailableKits): ?>
					<li><a class="mobile-nav__link" href="<?= HOST ?>#expert-kits">Готовые комплекты</a></li>
				<?php endif; ?>
				<li><a class="mobile-nav__link" href="<?= HOST ?>journal"<?= $publicSection === 'journal' ? ' aria-current="page"' : '' ?>>Журнал</a></li>
				<li><a class="mobile-nav__link" href="<?= HOST ?>favorites"<?= $publicSection === 'favorites' ? ' aria-current="page"' : '' ?>>Избранное<?= $favoritesCount > 0 ? ' (' . (int)$favoritesCount . ')' : '' ?></a></li>
				<li><a class="mobile-nav__link" href="<?= HOST ?>compare"<?= $publicSection === 'compare' ? ' aria-current="page"' : '' ?>>Сравнение<?= $compareCount > 0 ? ' (' . (int)$compareCount . ')' : '' ?></a></li>
				<li><a class="mobile-nav__link" href="<?= HOST ?>cart"<?= $publicSection === 'cart' ? ' aria-current="page"' : '' ?>>Корзина<?= $cartCount > 0 ? ' (' . (int)$cartCount . ')' : '' ?></a></li>
				<li><a class="mobile-nav__link" href="<?= e($profileLink['url']) ?>"<?= $isProfileNav ? ' aria-current="page"' : '' ?>><?= e($profileLink['label']) ?></a></li>
			</ul>
		</nav>
		<div class="mobile-nav__footer">
			<button class="btn btn--secondary btn--full" type="button" data-theme-toggle>Переключить тему</button>
			<a class="btn btn--primary btn--full" href="<?= HOST ?>planner">Собрать экипировку</a>
		</div>
	</div>
</div>

<?php
$flashItems = ['success' => $flashSuccess, 'error' => $flashError];
include ROOT . 'templates/components/flash-stack.tpl';
?>
