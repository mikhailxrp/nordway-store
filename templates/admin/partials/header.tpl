<?php
// Раздел админки по второму сегменту URL — для подсветки пункта меню и подписи в топбаре.
$adminPath    = trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$adminSection = explode('/', $adminPath)[1] ?? '';

if ($adminSection === '') {
	$adminSection = is_file(ROOT . 'app/controllers/admin/products/list.php') ? 'products' : 'blog';
}

$adminSectionTitles = [
	'products'   => 'Каталог товаров',
	'categories' => 'Категории каталога',
	'reviews'    => 'Отзывы покупателей',
	'blog'       => 'Журнал',
	'pages'      => 'Страницы',
	'files'      => 'Файловый менеджер',
	'backups'    => 'Резервные копии',
	'smtp'       => 'Настройки почты',
	'email'      => 'Email администратора',
	'password'   => 'Смена пароля',
	'system'     => 'Параметры сервера',
	'logs'       => 'Журнал ошибок',
];

// Счётчик отзывов, ждущих проверки, — для пункта меню.
require_once ROOT . 'app/models/reviews.php';
$pendingReviewsCount = isAdmin() ? countPendingReviews() : 0;

$adminTopbarTitle = $adminSectionTitles[$adminSection] ?? 'Панель управления';
?>
<?php if (isAdmin()): ?>
<div class="admin-shell">
	<?php include ROOT . 'templates/admin/components/admin-sidebar.tpl'; ?>

	<div class="admin-workspace">
		<header class="admin-topbar">
			<div class="admin-topbar__left">
				<button class="store-header__icon-action admin-topbar__burger" type="button" data-admin-nav-open aria-expanded="false" aria-controls="admin-sidebar" aria-label="Открыть боковое меню">
					<svg class="icon icon--md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false">
						<path d="M4 7h16M4 12h16M4 17h16"></path>
					</svg>
				</button>
				<span class="text-small"><?= e($adminTopbarTitle) ?></span>
			</div>

			<div class="admin-topbar__actions">
				<span class="admin-topbar__user">
					<span class="avatar avatar--sm" aria-hidden="true">АД</span>
					<span><?= e(currentUserEmail()) ?></span>
				</span>

				<form class="inline-form" method="post" action="<?= HOST ?>logout">
					<?= csrfField() ?>
					<button class="btn btn--ghost btn--sm" type="submit">Выйти</button>
				</form>

				<button class="theme-toggle" type="button" data-theme-toggle aria-label="Переключить светлую и тёмную тему">
					<svg class="theme-toggle__icon theme-toggle__icon--moon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
						<path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5Z"></path>
					</svg>
					<svg class="theme-toggle__icon theme-toggle__icon--sun" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
						<circle cx="12" cy="12" r="4"></circle>
						<path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"></path>
					</svg>
				</button>
			</div>
		</header>
<?php else: ?>
<header class="site-header">
	<div class="site-header__inner">
		<a class="site-header__logo" href="<?= HOST ?>">NORDWAY</a>

		<div class="site-header__actions">
			<button class="theme-toggle" type="button" data-theme-toggle aria-label="Сменить тему">
				<svg class="theme-toggle__icon theme-toggle__icon--moon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
					<path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5Z"></path>
				</svg>
				<svg class="theme-toggle__icon theme-toggle__icon--sun" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
					<circle cx="12" cy="12" r="4"></circle>
					<path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"></path>
				</svg>
			</button>
		</div>
	</div>
</header>
<?php endif; ?>
