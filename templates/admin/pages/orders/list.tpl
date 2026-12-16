<?php
$pageTitle  = 'Заказы — Панель управления NORDWAY';
$totalCount = count($orders);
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
				<h1 class="admin-page-head__title">Заказы</h1>
				<p class="admin-page-head__subtitle">
					Всего: <span class="data"><?= (int)$totalCount ?></span> <?= e(pluralRu($totalCount, 'заказ', 'заказа', 'заказов')) ?>
				</p>
			</div>
		</header>

		<section class="admin-panel" aria-label="Список заказов">
			<?php if (empty($orders)): ?>
				<div class="empty-state">
					<p class="empty-state__text">Заказов пока нет. Как только покупатель оформит покупку на сайте, заказ появится здесь.</p>
				</div>
			<?php else: ?>
				<div class="table-scroll">
					<table class="table admin-orders-table">
						<caption class="sr-only">Список заказов интернет-магазина NORDWAY</caption>
						<thead>
							<tr>
								<th scope="col">Номер</th>
								<th scope="col">Дата</th>
								<th scope="col">Покупатель</th>
								<th scope="col">Сумма</th>
								<th scope="col">Статус</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($orders as $order): ?>
								<?php
								$statusKey  = (string)$order['status'];
								$statusInfo = $statuses[$statusKey] ?? ['label' => $statusKey, 'badge' => 'badge--md'];
								?>
								<tr>
									<td class="data admin-cell-nowrap admin-orders-table__id">
										<a class="text-link" href="<?= HOST ?>admin/orders/<?= (int)$order['id'] ?>">
											<?= e((string)$order['number']) ?>
										</a>
									</td>
									<td class="tabular-nums admin-cell-nowrap admin-orders-table__items">
										<?= e(formatUtcDateTime((string)$order['created_at'])) ?>
									</td>
									<td class="admin-orders-table__customer">
										<a class="admin-list__title" href="<?= HOST ?>admin/orders/<?= (int)$order['id'] ?>">
											<?= e((string)$order['customer_name']) ?>
										</a>
									</td>
									<td class="tabular-nums admin-cell-nowrap admin-orders-table__total">
										<strong><?= e(formatPrice((int)$order['total'])) ?></strong>
									</td>
									<td class="admin-orders-table__status">
										<span class="badge <?= e($statusInfo['badge']) ?>"><?= e($statusInfo['label']) ?></span>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</section>
	</main>

	<?php include ROOT . 'templates/admin/partials/footer.tpl'; ?>
</body>

</html>
