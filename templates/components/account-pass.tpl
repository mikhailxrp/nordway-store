<?php
/*
Карточка покупателя в личном кабинете: кто вошёл, сколько заказов,
навигация по разделам и выход. Ожидает $account из buildAccountSummary().
*/
$accountSection = (string)$account['section'];
$accountLinks   = [
	'orders'   => ['url' => HOST . 'account', 'label' => 'Мои заказы', 'short' => 'Заказы', 'icon' => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><path d="M3 6h18"></path><path d="M16 10a4 4 0 0 1-8 0"></path>'],
	'trips'    => ['url' => HOST . 'account/trips', 'label' => 'Мои проекты', 'short' => 'Проекты', 'icon' => '<polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"></polygon><line x1="9" y1="3" x2="9" y2="18"></line><line x1="15" y1="6" x2="15" y2="21"></line>'],
	'favorites' => ['url' => HOST . 'favorites', 'label' => 'Избранное', 'short' => 'Избранное', 'icon' => '<path d="M12 20.5s-7-4.5-9-8.5C1.5 9 3.5 5.5 7 5.5c2 0 3.7 1.1 5 2.8 1.3-1.7 3-2.8 5-2.8 3.5 0 5.5 3.5 4 6.5-2 4-9 8.5-9 8.5z"></path>'],
	'profile'  => ['url' => HOST . 'account/profile', 'label' => 'Профиль и доставка', 'short' => 'Профиль', 'icon' => '<circle cx="12" cy="8" r="4"></circle><path d="M4 20c1.6-3.8 4.4-5.5 8-5.5s6.4 1.7 8 5.5"></path>'],
	'security' => ['url' => HOST . 'account/password', 'label' => 'Безопасность', 'short' => 'Пароль', 'icon' => '<rect x="4" y="11" width="16" height="10" rx="2"></rect><path d="M8 11V7a4 4 0 0 1 8 0v4"></path>'],
];
$ordersCount = (int)$account['orders_count'];
$linkCounts  = [
	'orders'    => $ordersCount,
	'trips'     => (int)($account['trips_count'] ?? 0),
	'favorites' => (int)($account['favorites_count'] ?? 0),
];
?>
<aside class="account-pass" aria-label="Покупатель">
	<div class="account-pass__head">
		<span class="avatar account-pass__avatar" aria-hidden="true"><?= e((string)$account['initials']) ?></span>
		<div class="account-pass__who">
			<p class="account-pass__name"><?= e((string)$account['name']) ?></p>
			<p class="account-pass__email" title="<?= e((string)$account['email']) ?>"><?= e((string)$account['email']) ?></p>
		</div>
	</div>

	<dl class="account-pass__stats">
		<div class="account-pass__stat">
			<dt class="account-pass__stat-label"><?= e(pluralRu($ordersCount, 'Заказ', 'Заказа', 'Заказов')) ?></dt>
			<dd class="account-pass__stat-value"><?= $ordersCount ?></dd>
		</div>
		<div class="account-pass__stat">
			<dt class="account-pass__stat-label">Покупки</dt>
			<dd class="account-pass__stat-value"><?= e(formatPrice((int)$account['total_spent'])) ?></dd>
		</div>
	</dl>

	<?php if ((string)$account['member_since'] !== ''): ?>
		<p class="account-pass__since">В NORDWAY <?= e((string)$account['member_since']) ?></p>
	<?php endif; ?>

	<nav class="account-pass__nav" aria-label="Разделы личного кабинета">
		<ul class="account-pass__nav-list">
			<?php foreach ($accountLinks as $key => $link): ?>
				<li class="account-pass__nav-item">
					<a class="account-pass__link" href="<?= e($link['url']) ?>" aria-label="<?= e($link['label']) ?>"<?= $accountSection === $key ? ' aria-current="page"' : '' ?>>
						<svg class="account-pass__link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><?= $link['icon'] ?></svg>
						<span class="account-pass__link-label" aria-hidden="true"><?= e($link['label']) ?></span>
						<span class="account-pass__link-short" aria-hidden="true"><?= e($link['short']) ?></span>
						<?php if (($linkCounts[$key] ?? 0) > 0): ?>
							<span class="account-pass__link-count" aria-hidden="true"><?= (int)$linkCounts[$key] ?></span>
						<?php endif; ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>

	<form class="account-pass__logout" method="post" action="<?= HOST ?>logout">
		<?= csrfField() ?>
		<button class="account-pass__logout-btn" type="submit">
			<svg class="account-pass__link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><path d="M16 17l5-5-5-5"></path><path d="M21 12H9"></path></svg>
			<span>Выйти</span>
		</button>
	</form>
</aside>
