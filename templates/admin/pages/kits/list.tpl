<?php
$pageTitle  = 'Комплекты — Панель управления NORDWAY';
$totalCount = count($kits);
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
				<h1 class="admin-page-head__title">Готовые комплекты</h1>
				<p class="admin-page-head__subtitle">
					Всего: <span class="data"><?= (int)$totalCount ?></span> <?= e(pluralRu($totalCount, 'комплект', 'комплекта', 'комплектов')) ?>
				</p>
			</div>
			<div class="admin-page-head__actions">
				<a class="btn btn--secondary" href="<?= HOST ?>admin/planner">Правила планировщика</a>
				<a class="btn btn--primary" href="<?= HOST ?>admin/kits/create">Создать комплект</a>
			</div>
		</header>

		<section class="admin-panel" aria-label="Таблица готовых комплектов">
			<?php if (empty($kits)): ?>
				<div class="empty-state">
					<p class="empty-state__text">Готовых комплектов пока нет. Соберите первый набор снаряжения для главной и статей журнала.</p>
					<div class="empty-state__action">
						<a class="btn btn--primary" href="<?= HOST ?>admin/kits/create">Создать первый комплект</a>
					</div>
				</div>
			<?php else: ?>
				<div class="table-scroll">
					<table class="table admin-products-table">
						<caption class="sr-only">Готовые экспертные комплекты NORDWAY</caption>
						<thead>
							<tr>
								<th scope="col">Комплект</th>
								<th scope="col">Маршрут и сезон</th>
								<th scope="col">Позиций</th>
								<th scope="col">Порядок</th>
								<th scope="col">Статус</th>
								<th scope="col" class="table__col-actions">Действия</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($kits as $kit): ?>
								<?php
								$productsCount  = (int)$kit['products_count'];
								$publishedCount = (int)$kit['published_products_count'];
								$tripLabel      = $tripTypes[$kit['trip_type']] ?? $kit['trip_type'];
								$seasonLabel    = $seasons[$kit['season']] ?? $kit['season'];
								?>
								<tr>
									<td class="admin-products-table__product">
										<div class="admin-product-cell">
											<?php if ($kit['cover'] !== null): ?>
												<?php
												$image         = $kit['cover'];
												$imageAlt      = $kit['title'];
												$imageClass    = 'admin-product-cell__thumb';
												$imageSizes    = '52px';
												$imagePriority = false;
												include ROOT . 'templates/components/responsive-image.tpl';
												?>
											<?php else: ?>
												<div class="admin-product-cell__thumb" aria-hidden="true"></div>
											<?php endif; ?>
											<div>
												<a class="admin-product-cell__title" href="<?= HOST ?>admin/kits/<?= (int)$kit['id'] ?>/edit">
													<?= e($kit['title']) ?>
												</a>
												<div class="admin-product-cell__meta">
													<span class="admin-product-cell__sku"><?= e($kit['slug']) ?></span>
													<?php if ($kit['badge'] !== ''): ?>
														<span class="badge badge--sm"><?= e($kit['badge']) ?></span>
													<?php endif; ?>
												</div>
											</div>
										</div>
									</td>
									<td class="admin-products-table__meta" data-label="Маршрут и сезон">
										<?= e($tripLabel) ?>, <?= e(mb_strtolower($seasonLabel)) ?>
									</td>
									<td class="tabular-nums admin-products-table__meta" data-label="Позиций">
										<?= (int)$productsCount ?>
										<?php if ($publishedCount < $productsCount): ?>
											<span class="text-small">(активно <?= (int)$publishedCount ?>)</span>
										<?php endif; ?>
									</td>
									<td class="tabular-nums admin-products-table__meta" data-label="Порядок">
										<?= (int)$kit['sort_order'] ?>
									</td>
									<td class="admin-products-table__status">
										<?php if ($kit['status'] === 'published'): ?>
											<span class="badge badge--success">Опубликован</span>
										<?php else: ?>
											<span class="badge badge--warning">Черновик</span>
										<?php endif; ?>
									</td>
									<td class="table__actions admin-products-table__actions">
										<?php if (!empty($kit['is_available'])): ?>
											<a class="btn btn--ghost btn--sm" href="<?= HOST ?>planner?kit=<?= e($kit['slug']) ?>" target="_blank" rel="noopener noreferrer">Открыть на сайте</a>
										<?php endif; ?>
										<a class="btn btn--secondary btn--sm" href="<?= HOST ?>admin/kits/<?= (int)$kit['id'] ?>/edit">Изменить</a>

										<form class="inline-form" method="post"
											action="<?= HOST ?>admin/kits/<?= (int)$kit['id'] ?>/delete"
											data-confirm="Удалить комплект «<?= e($kit['title']) ?>»? Привязка к статьям будет снята.">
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
