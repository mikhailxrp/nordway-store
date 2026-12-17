<?php
$pageTitle       = 'Личный кабинет — NORDWAY';
$pageDescription = 'Личный кабинет покупателя NORDWAY: профиль и история заказов.';
?>
<!DOCTYPE html>
<html lang="ru">

<head>
	<?php include ROOT . 'templates/partials/head.tpl'; ?>
</head>

<body>
	<?php include ROOT . 'templates/partials/header.tpl'; ?>

	<main class="page">
		<div class="container">
			<nav class="page-breadcrumbs" aria-label="Хлебные крошки">
				<ol class="breadcrumbs__list">
					<li class="breadcrumbs__item">
						<a class="breadcrumbs__link" href="<?= HOST ?>">Главная</a>
						<svg class="icon icon--xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
							<path d="M9 18l6-6-6-6"></path>
						</svg>
					</li>
					<li class="breadcrumbs__item">
						<span class="breadcrumbs__current" aria-current="page">Личный кабинет</span>
					</li>
				</ol>
			</nav>

			<section class="store-section store-section--compact-top account-page" aria-labelledby="account-heading">
				<div class="account-layout">
					<?php include ROOT . 'templates/components/account-pass.tpl'; ?>

					<div class="account-main">
						<header class="account-main__head">
							<h1 class="account-main__title" id="account-heading">Мои заказы</h1>
							<p class="account-main__lead">История заказов, оформленных из этого аккаунта. Статус обновляется, как только магазин передаёт заказ дальше.</p>
						</header>

						<?php if (empty($orders)): ?>
							<div class="empty-state account-empty">
								<p class="empty-state__text">У вас пока нет оформленных заказов. Выберите снаряжение в каталоге или соберите комплект в планировщике.</p>
								<div class="empty-state__action">
									<a class="btn btn--primary" href="<?= HOST ?>catalog">Перейти в каталог</a>
									<a class="btn btn--secondary" href="<?= HOST ?>planner">Собрать комплект</a>
								</div>
							</div>
						<?php else: ?>
							<div class="card card--flat account-orders-card">
								<div class="table-scroll">
									<table class="table account-orders-table">
										<caption class="sr-only">История ваших заказов</caption>
										<thead>
											<tr>
												<th scope="col">Номер заказа</th>
												<th scope="col">Дата</th>
												<th scope="col">Товары</th>
												<th scope="col">Статус</th>
												<th scope="col">Сумма</th>
												<th scope="col"><span class="sr-only">Действия</span></th>
											</tr>
										</thead>
										<tbody>
											<?php foreach ($orders as $order): ?>
												<?php
												$statusKey  = (string)$order['status'];
												$statusInfo = $statuses[$statusKey] ?? ['label' => $statusKey, 'badge' => 'badge--info'];
												$itemsCount = (int)$order['items_count'];
												$orderUrl   = HOST . 'account/orders/' . rawurlencode((string)$order['number']);
												?>
												<tr>
													<td class="account-orders-table__number" data-label="Номер заказа">
														<a class="account-orders-table__link data" href="<?= e($orderUrl) ?>">
															<?= e((string)$order['number']) ?>
														</a>
													</td>
													<td class="tabular-nums account-orders-table__date" data-label="Дата">
														<?= e(formatUtcDateTime((string)$order['created_at'])) ?>
													</td>
													<td class="tabular-nums" data-label="Товары">
														<?= $itemsCount ?> <?= e(pluralRu($itemsCount, 'товар', 'товара', 'товаров')) ?>
													</td>
													<td data-label="Статус">
														<span class="badge <?= e($statusInfo['badge']) ?>"><?= e($statusInfo['label']) ?></span>
													</td>
													<td class="tabular-nums account-orders-table__total" data-label="Сумма">
														<strong><?= e(formatPrice((int)$order['total'])) ?></strong>
													</td>
													<td class="table__actions account-orders-table__actions">
														<a class="btn btn--secondary btn--sm" href="<?= e($orderUrl) ?>">Открыть заказ</a>
													</td>
												</tr>
											<?php endforeach; ?>
										</tbody>
									</table>
								</div>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</section>
		</div>
	</main>

	<?php include ROOT . 'templates/partials/footer.tpl'; ?>
</body>

</html>
