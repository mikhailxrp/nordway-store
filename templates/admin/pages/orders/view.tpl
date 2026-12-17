<?php
$pageTitle = 'Заказ ' . $order['number'] . ' — Панель управления NORDWAY';
?>
<!DOCTYPE html>
<html lang="ru">

<head>
	<?php include ROOT . 'templates/admin/partials/head.tpl'; ?>
</head>

<body>
	<?php include ROOT . 'templates/admin/partials/header.tpl'; ?>

	<main class="admin-main">
		<?php if ($success !== null): ?>
			<div class="alert alert--success" role="status" data-alert data-alert-auto-dismiss="5000">
				<svg class="alert__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
					<path d="M20 6L9 17l-5-5"></path>
				</svg>
				<div class="alert__content"><?= e($success) ?></div>
			</div>
		<?php endif; ?>

		<?php if ($error !== null): ?>
			<div class="alert alert--error" role="alert">
				<svg class="alert__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
					<circle cx="12" cy="12" r="9"></circle>
					<path d="M12 8v5M12 16h.01"></path>
				</svg>
				<div class="alert__content"><?= e($error) ?></div>
			</div>
		<?php endif; ?>

		<header class="admin-page-head">
			<div>
				<h1 class="admin-page-head__title">
					Заказ <span class="data"><?= e((string)$order['number']) ?></span>
				</h1>
				<p class="admin-page-head__subtitle">
					Оформлен <?= e(formatUtcDateTime((string)$order['created_at'])) ?>
					<span class="badge <?= e($statusInfo['badge']) ?>"><?= e($statusInfo['label']) ?></span>
				</p>
			</div>
			<div class="admin-page-head__actions">
				<a class="btn btn--secondary" href="<?= HOST ?>admin/orders">К списку заказов</a>
			</div>
		</header>

		<div class="admin-form-layout">
			<div class="admin-form-col">
				<section class="admin-panel" aria-labelledby="order-items-heading">
					<div class="admin-panel__head">
						<h2 class="admin-panel__title" id="order-items-heading">Состав заказа</h2>
					</div>

					<div class="table-scroll">
						<table class="table admin-order-items-table">
							<caption class="sr-only">Позиции заказа <?= e((string)$order['number']) ?></caption>
							<thead>
								<tr>
									<th scope="col">Товар</th>
									<th scope="col">Артикул</th>
									<th scope="col">Цена</th>
									<th scope="col">Кол-во</th>
									<th scope="col">Сумма</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($items as $item): ?>
									<?php $lineTotal = (int)$item['price'] * (int)$item['quantity']; ?>
									<tr>
										<td class="admin-order-items-table__name">
											<?php if ($item['product_id'] !== null && !empty($item['product_slug'])): ?>
												<a class="text-link" href="<?= HOST ?>admin/products/<?= (int)$item['product_id'] ?>/edit">
													<?= e((string)$item['name']) ?>
												</a>
											<?php else: ?>
												<span><?= e((string)$item['name']) ?></span>
											<?php endif; ?>
											<?php if ((string)($item['variant_label'] ?? '') !== ''): ?>
												<div class="text-small"><?= e((string)$item['variant_label']) ?></div>
											<?php endif; ?>
										</td>
										<td class="data admin-cell-nowrap admin-order-items-table__sku"><?= e((string)$item['sku']) ?></td>
										<td class="tabular-nums admin-cell-nowrap admin-order-items-table__meta" data-label="Цена"><?= e(formatPrice((int)$item['price'])) ?></td>
										<td class="tabular-nums admin-cell-nowrap admin-order-items-table__meta" data-label="Кол-во"><?= (int)$item['quantity'] ?></td>
										<td class="tabular-nums admin-cell-nowrap admin-order-items-table__total" data-label="Сумма"><strong><?= e(formatPrice($lineTotal)) ?></strong></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>

					<div class="order-summary__row">
						<span>Товары</span>
						<span><?= e(formatPrice((int)$order['items_total'])) ?></span>
					</div>
					<div class="order-summary__row">
						<span>Доставка (<?= e($deliveryLabel) ?>)</span>
						<span><?= (int)$order['delivery_price'] === 0 ? 'Бесплатно' : e(formatPrice((int)$order['delivery_price'])) ?></span>
					</div>
					<div class="order-summary__row order-summary__total">
						<span>Итого</span>
						<span><?= e(formatPrice((int)$order['total'])) ?></span>
					</div>
				</section>

				<section class="admin-panel" aria-labelledby="order-customer-heading">
					<div class="admin-panel__head">
						<h2 class="admin-panel__title" id="order-customer-heading">Покупатель и доставка</h2>
					</div>

					<ul class="admin-list">
						<li class="admin-list__item">
							<span class="admin-list__meta">Покупатель</span>
							<span class="admin-list__title"><?= e((string)$order['customer_name']) ?></span>
						</li>
						<li class="admin-list__item">
							<span class="admin-list__meta">Телефон</span>
							<span class="admin-list__title tabular-nums"><?= e((string)$order['phone']) ?></span>
						</li>
						<li class="admin-list__item">
							<span class="admin-list__meta">Email</span>
							<span class="admin-list__title"><?= e((string)$order['email']) ?></span>
						</li>
						<li class="admin-list__item">
							<span class="admin-list__meta">Доставка</span>
							<span class="admin-list__title"><?= e($deliveryLabel) ?></span>
						</li>
						<?php if ((string)$order['delivery_address'] !== ''): ?>
							<li class="admin-list__item">
								<span class="admin-list__meta">Адрес</span>
								<span class="admin-list__title"><?= e((string)$order['delivery_address']) ?></span>
							</li>
						<?php endif; ?>
						<li class="admin-list__item">
							<span class="admin-list__meta">Оплата</span>
							<span class="admin-list__title"><?= e($paymentLabel) ?></span>
						</li>
						<?php if ((string)$order['comment'] !== ''): ?>
							<li class="admin-list__item">
								<span class="admin-list__meta">Комментарий</span>
								<span class="admin-list__title"><?= nl2br(e((string)$order['comment'])) ?></span>
							</li>
						<?php endif; ?>
					</ul>
				</section>
			</div>

			<div class="admin-form-col">
				<section class="admin-panel" aria-labelledby="order-status-heading">
					<div class="admin-panel__head">
						<h2 class="admin-panel__title" id="order-status-heading">Статус заказа</h2>
					</div>

					<form class="admin-form-col" method="post" action="<?= HOST ?>admin/orders/<?= (int)$order['id'] ?>/status">
						<?= csrfField() ?>

						<div class="field">
							<label class="field__label" for="order-status">Статус</label>
							<div class="select">
								<select class="input" id="order-status" name="status">
									<?php foreach ($statuses as $key => $info): ?>
										<option value="<?= e($key) ?>"<?= (string)$order['status'] === $key ? ' selected' : '' ?>>
											<?= e($info['label']) ?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>

						<button class="btn btn--primary btn--full" type="submit">Сохранить статус</button>
					</form>
				</section>
			</div>
		</div>
	</main>

	<?php include ROOT . 'templates/admin/partials/footer.tpl'; ?>
</body>

</html>
