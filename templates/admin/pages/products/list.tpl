<?php
$pageTitle  = 'Товары — Панель управления NORDWAY';
$totalCount = count($products);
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
				<h1 class="admin-page-head__title">Товары каталога</h1>
				<p class="admin-page-head__subtitle">
					Всего: <span class="data"><?= (int)$totalCount ?></span> <?= e(pluralRu($totalCount, 'товар', 'товара', 'товаров')) ?>
				</p>
			</div>
			<div class="admin-page-head__actions">
				<a class="btn btn--secondary" href="<?= HOST ?>admin/categories">Категории</a>
				<a class="btn btn--primary" href="<?= HOST ?>admin/products/create">Добавить товар</a>
			</div>
		</header>

		<section class="admin-panel" aria-label="Таблица товаров">
			<?php if (empty($products)): ?>
				<div class="empty-state">
					<p class="empty-state__text">Товаров пока нет. Добавьте первую позицию снаряжения в каталог.</p>
					<div class="empty-state__action">
						<a class="btn btn--primary" href="<?= HOST ?>admin/products/create">Добавить первый товар</a>
					</div>
				</div>
			<?php else: ?>
				<div class="table-scroll">
					<table class="table admin-products-table">
						<caption class="sr-only">Таблица товаров интернет-магазина NORDWAY</caption>
						<thead>
							<tr>
								<th scope="col">Товар</th>
								<th scope="col">Категория</th>
								<th scope="col">Вес</th>
								<th scope="col">Цена</th>
								<th scope="col">Статус</th>
								<th scope="col" class="table__col-actions">Действия</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($products as $product): ?>
								<tr>
									<td class="admin-products-table__product">
										<div class="admin-product-cell">
											<?php if ($product['cover'] !== null): ?>
												<?php
												$image         = $product['cover'];
												$imageAlt      = $product['name'];
												$imageClass    = 'admin-product-cell__thumb';
												$imageSizes    = '52px';
												$imagePriority = false;
												include ROOT . 'templates/components/responsive-image.tpl';
												?>
											<?php else: ?>
												<div class="admin-product-cell__thumb" aria-hidden="true"></div>
											<?php endif; ?>
											<div>
												<a class="admin-product-cell__title" href="<?= HOST ?>admin/products/<?= (int)$product['id'] ?>/edit">
													<?= e($product['name']) ?>
												</a>
												<div class="admin-product-cell__meta">
													<span class="admin-product-cell__sku"><?= e($product['sku']) ?></span>
													<?php if ((int)$product['variants_count'] > 0): ?>
														<span class="badge badge--sm"><?= (int)$product['variants_count'] ?> <?= e(pluralRu((int)$product['variants_count'], 'вариант', 'варианта', 'вариантов')) ?></span>
													<?php endif; ?>
												</div>
											</div>
										</div>
									</td>
									<td class="admin-products-table__meta" data-label="Категория"><?= e($product['category_name']) ?></td>
									<td class="tabular-nums admin-products-table__meta" data-label="Вес">
										<?= $product['weight_g'] !== null ? e(number_format((int)$product['weight_g'], 0, '', ' ') . ' г') : '—' ?>
									</td>
									<td class="tabular-nums admin-products-table__meta admin-products-table__price" data-label="Цена">
										<strong><?= e(formatPrice((int)$product['price'])) ?></strong>
									</td>
									<td class="admin-products-table__status">
										<?php if ((int)$product['is_published'] === 1): ?>
											<span class="badge badge--success">Опубликован</span>
										<?php else: ?>
											<span class="badge badge--warning">Черновик</span>
										<?php endif; ?>
										<?php if ((int)$product['is_featured'] === 1): ?>
											<span class="badge badge--hit">Хит</span>
										<?php endif; ?>
									</td>
									<td class="table__actions admin-products-table__actions">
										<a class="btn btn--secondary btn--sm" href="<?= HOST ?>admin/products/<?= (int)$product['id'] ?>/edit">Изменить</a>

										<form class="inline-form" method="post"
											action="<?= HOST ?>admin/products/<?= (int)$product['id'] ?>/delete"
											data-confirm="Удалить товар «<?= e($product['name']) ?>» вместе с фотографиями?">
											<?= csrfField() ?>
											<button class="btn btn--danger btn--sm" type="submit">Удалить</button>
										</form>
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
