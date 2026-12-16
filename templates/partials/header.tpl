<?php
$publicPath    = trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$publicSection = explode('/', $publicPath)[0] ?? '';
$isCatalogNav  = in_array($publicSection, ['catalog', 'product'], true);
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
				<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
					<path d="M18 6L6 18M6 6l12 12"></path>
				</svg>
			</button>
		</div>
	</div>

	<div class="store-header__main">
		<div class="container store-header__inner">
			<a class="brand-logo" href="<?= HOST ?>">
				<svg class="icon icon--lg" viewBox="0 0 32 24" fill="none" aria-hidden="true" focusable="false">
					<path d="M2 21L11 5l6 9 4-6 9 13" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"></path>
					<path d="M8.5 9.5L11 5l3 4.5" stroke="#D87936" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"></path>
				</svg>
				<span>NORDWAY</span>
			</a>

			<nav aria-label="Основная навигация">
				<ul class="store-header__nav-list">
					<li class="store-header__nav-item">
						<a class="store-header__nav-link" href="<?= HOST ?>"<?= $publicSection === '' ? ' aria-current="page"' : '' ?>>Главная</a>
					</li>
					<li class="store-header__nav-item">
						<a class="store-header__nav-link" href="<?= HOST ?>catalog"<?= $isCatalogNav ? ' aria-current="page"' : '' ?>>Каталог</a>
					</li>
					<?php if (isAdmin()): ?>
						<li class="store-header__nav-item">
							<a class="store-header__nav-link" href="<?= HOST ?>admin">Админка</a>
						</li>
					<?php endif; ?>
				</ul>
			</nav>

			<div class="store-header__actions">
				<button class="store-header__icon-action" type="button" data-theme-toggle aria-label="Переключить светлую и тёмную тему">
					<svg class="theme-toggle__icon theme-toggle__icon--moon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
						<path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5Z"></path>
					</svg>
					<svg class="theme-toggle__icon theme-toggle__icon--sun" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
						<circle cx="12" cy="12" r="4"></circle>
						<path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"></path>
					</svg>
				</button>

				<button class="store-header__icon-action store-header__burger" type="button" data-mobile-nav-open aria-expanded="false" aria-controls="mobile-nav-drawer" aria-label="Открыть меню навигации">
					<svg class="icon icon--md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false">
						<path d="M4 7h16M4 12h16M4 17h16"></path>
					</svg>
				</button>
			</div>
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
				<li><a class="mobile-nav__link" href="<?= HOST ?>catalog"<?= $isCatalogNav ? ' aria-current="page"' : '' ?>>Каталог снаряжения</a></li>
				<?php if (isAdmin()): ?>
					<li><a class="mobile-nav__link" href="<?= HOST ?>admin">Панель управления</a></li>
				<?php endif; ?>
			</ul>
		</nav>
		<div class="mobile-nav__footer">
			<a class="btn btn--primary btn--full" href="<?= HOST ?>catalog">Перейти в каталог</a>
		</div>
	</div>
</div>
