<?php
// Боковая навигация админ-панели NORDWAY. Ожидает $adminSection и $pendingReviewsCount из header.tpl.
?>
<div class="admin-sidebar__backdrop" data-admin-backdrop hidden></div>

<aside class="admin-sidebar" id="admin-sidebar" data-admin-sidebar aria-label="Навигация админ-панели">
	<div class="admin-sidebar__head">
		<a class="brand-logo brand-logo--inverse" href="<?= HOST ?>admin">
			<svg class="icon icon--lg" viewBox="0 0 32 24" fill="none" aria-hidden="true" focusable="false">
				<path d="M2 21L11 5l6 9 4-6 9 13" stroke="#F5F3EE" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"></path>
				<path d="M8.5 9.5L11 5l3 4.5" stroke="#D87936" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"></path>
			</svg>
			<span>NORDWAY</span>
		</a>
		<button class="admin-sidebar__close" type="button" data-admin-nav-close aria-label="Закрыть меню">
			<svg class="icon icon--md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
				<path d="M18 6L6 18M6 6l12 12"></path>
			</svg>
		</button>
	</div>

	<nav class="admin-sidebar__group" aria-label="Каталог магазина">
		<span class="admin-sidebar__group-label">Магазин</span>
		<a class="admin-sidebar__link" href="<?= HOST ?>admin/products"<?= $adminSection === 'products' ? ' aria-current="page"' : '' ?>>
			<span class="admin-sidebar__link-main">
				<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
					<path d="M6 7h12v13H6zM9 7V5a3 3 0 0 1 6 0v2"></path>
				</svg>
				<span>Товары</span>
			</span>
		</a>
		<a class="admin-sidebar__link" href="<?= HOST ?>admin/categories"<?= $adminSection === 'categories' ? ' aria-current="page"' : '' ?>>
			<span class="admin-sidebar__link-main">
				<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
					<path d="M3 7h7l2 2h9v10H3z"></path>
				</svg>
				<span>Категории</span>
			</span>
		</a>
		<a class="admin-sidebar__link" href="<?= HOST ?>admin/orders"<?= $adminSection === 'orders' ? ' aria-current="page"' : '' ?>>
			<span class="admin-sidebar__link-main">
				<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
					<path d="M6 2h9l5 5v15H6zM15 2v5h5"></path>
				</svg>
				<span>Заказы</span>
			</span>
		</a>
		<a class="admin-sidebar__link" href="<?= HOST ?>admin/reviews"<?= $adminSection === 'reviews' ? ' aria-current="page"' : '' ?>>
			<span class="admin-sidebar__link-main">
				<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
					<path d="M4 5h16v11H10l-5 4v-4H4zM8 9h8M8 12h5"></path>
				</svg>
				<span>Отзывы</span>
			</span>
			<?php if ($pendingReviewsCount > 0): ?>
				<span class="counter-badge"><?= (int)$pendingReviewsCount ?><span class="sr-only"> на проверке</span></span>
			<?php endif; ?>
		</a>
		<a class="admin-sidebar__link" href="<?= HOST ?>admin/planner"<?= $adminSection === 'planner' ? ' aria-current="page"' : '' ?>>
			<span class="admin-sidebar__link-main">
				<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
					<circle cx="12" cy="12" r="9"></circle>
					<path d="M16.24 7.76l-2.12 6.36-6.36 2.12 2.12-6.36 6.36-2.12Z"></path>
				</svg>
				<span>Планировщик</span>
			</span>
		</a>
		<a class="admin-sidebar__link" href="<?= HOST ?>admin/kits"<?= $adminSection === 'kits' ? ' aria-current="page"' : '' ?>>
			<span class="admin-sidebar__link-main">
				<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
					<rect x="4" y="6" width="16" height="14" rx="2"></rect>
					<path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M4 11h16"></path>
				</svg>
				<span>Комплекты</span>
			</span>
		</a>
		<a class="admin-sidebar__link" href="<?= HOST ?>admin/blog"<?= $adminSection === 'blog' ? ' aria-current="page"' : '' ?>>
			<span class="admin-sidebar__link-main">
				<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
					<path d="M5 4h14v16H5zM9 9h6M9 13h6M9 17h4"></path>
				</svg>
				<span>Журнал</span>
			</span>
		</a>
	</nav>

	<?php
	// Группа «Система» свёрнута, пока открыт не её раздел.
	$systemSections  = ['pages', 'files', 'backups', 'smtp', 'email', 'password', 'system', 'logs'];
	$isSystemSection = in_array($adminSection, $systemSections, true);
	?>
	<nav class="admin-sidebar__group" aria-label="Контент и система">
		<details class="admin-sidebar__collapse"<?= $isSystemSection ? ' open' : '' ?>>
			<summary class="admin-sidebar__collapse-toggle">
				<span>Система</span>
				<svg class="admin-sidebar__collapse-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
					<path d="M6 9l6 6 6-6"></path>
				</svg>
			</summary>
			<div class="admin-sidebar__collapse-body">
				<a class="admin-sidebar__link" href="<?= HOST ?>admin/pages"<?= $adminSection === 'pages' ? ' aria-current="page"' : '' ?>>
					<span class="admin-sidebar__link-main">
						<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
							<path d="M6 2h9l5 5v15H6zM15 2v5h5"></path>
						</svg>
						<span>Страницы</span>
					</span>
				</a>
				<a class="admin-sidebar__link" href="<?= HOST ?>admin/files"<?= $adminSection === 'files' ? ' aria-current="page"' : '' ?>>
					<span class="admin-sidebar__link-main">
						<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
							<rect x="3" y="4" width="18" height="16" rx="2"></rect>
							<circle cx="8.5" cy="9.5" r="1.5"></circle>
							<path d="M21 16l-5-5-7 7"></path>
						</svg>
						<span>Файлы</span>
					</span>
				</a>
				<a class="admin-sidebar__link" href="<?= HOST ?>admin/backups"<?= $adminSection === 'backups' ? ' aria-current="page"' : '' ?>>
					<span class="admin-sidebar__link-main">
						<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
							<ellipse cx="12" cy="5" rx="8" ry="3"></ellipse>
							<path d="M4 5v14c0 1.66 3.58 3 8 3s8-1.34 8-3V5M4 12c0 1.66 3.58 3 8 3s8-1.34 8-3"></path>
						</svg>
						<span>Копии</span>
					</span>
				</a>
				<a class="admin-sidebar__link" href="<?= HOST ?>admin/smtp"<?= $adminSection === 'smtp' ? ' aria-current="page"' : '' ?>>
					<span class="admin-sidebar__link-main">
						<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
							<rect x="3" y="5" width="18" height="14" rx="2"></rect>
							<path d="M3 7l9 6 9-6"></path>
						</svg>
						<span>Почта</span>
					</span>
				</a>
				<a class="admin-sidebar__link" href="<?= HOST ?>admin/email"<?= $adminSection === 'email' ? ' aria-current="page"' : '' ?>>
					<span class="admin-sidebar__link-main">
						<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
							<circle cx="12" cy="12" r="4"></circle>
							<path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-4 8"></path>
						</svg>
						<span>Email</span>
					</span>
				</a>
				<a class="admin-sidebar__link" href="<?= HOST ?>admin/password"<?= $adminSection === 'password' ? ' aria-current="page"' : '' ?>>
					<span class="admin-sidebar__link-main">
						<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
							<rect x="4" y="11" width="16" height="10" rx="2"></rect>
							<path d="M8 11V7a4 4 0 0 1 8 0v4"></path>
						</svg>
						<span>Пароль</span>
					</span>
				</a>
				<a class="admin-sidebar__link" href="<?= HOST ?>admin/system"<?= $adminSection === 'system' ? ' aria-current="page"' : '' ?>>
					<span class="admin-sidebar__link-main">
						<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
							<rect x="3" y="4" width="18" height="6" rx="1"></rect>
							<rect x="3" y="14" width="18" height="6" rx="1"></rect>
							<path d="M7 7h.01M7 17h.01"></path>
						</svg>
						<span>Сервер</span>
					</span>
				</a>
				<a class="admin-sidebar__link" href="<?= HOST ?>admin/logs"<?= $adminSection === 'logs' ? ' aria-current="page"' : '' ?>>
					<span class="admin-sidebar__link-main">
						<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
							<path d="M12 9v4M12 17h.01"></path>
							<path d="M10.3 3.9L1.8 18.5A2 2 0 0 0 3.5 21h17a2 2 0 0 0 1.7-2.5L13.7 3.9a2 2 0 0 0-3.4 0Z"></path>
						</svg>
						<span>Ошибки</span>
					</span>
				</a>
			</div>
		</details>
	</nav>

	<div class="admin-sidebar__footer">
		<a class="admin-sidebar__link" href="<?= HOST ?>catalog">Открыть каталог на сайте</a>
		<a class="admin-sidebar__link" href="<?= HOST ?>">На главную сайта</a>
	</div>
</aside>
