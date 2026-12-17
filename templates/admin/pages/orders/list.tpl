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
		<?php
		$flashItems = ['success' => $success, 'error' => $error];
		include ROOT . 'templates/admin/components/flash-stack.tpl';
		?>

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
