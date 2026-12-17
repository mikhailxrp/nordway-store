<?php
$pageTitle  = 'Категории — Панель управления NORDWAY';
$totalCount = count($categories);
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
				<h1 class="admin-page-head__title">Категории каталога</h1>
				<p class="admin-page-head__subtitle">
					Всего: <span class="data"><?= (int)$totalCount ?></span> <?= e(pluralRu($totalCount, 'категория', 'категории', 'категорий')) ?>
				</p>
			</div>
			<div class="admin-page-head__actions">
				<a class="btn btn--primary" href="<?= HOST ?>admin/categories/create">Добавить категорию</a>
			</div>
		</header>

		<section class="admin-panel" aria-label="Список категорий">
			<?php if (empty($categories)): ?>
				<div class="empty-state">
					<p class="empty-state__text">Категорий пока нет. Создайте первую категорию, чтобы наполнять каталог товарами.</p>
					<div class="empty-state__action">
						<a class="btn btn--primary" href="<?= HOST ?>admin/categories/create">Создать первую категорию</a>
					</div>
				</div>
			<?php else: ?>
				<div class="table-scroll">
					<table class="table">
						<caption class="sr-only">Список категорий каталога NORDWAY</caption>
						<thead>
							<tr>
								<th scope="col">Название</th>
								<th scope="col">URL (slug)</th>
								<th scope="col">Порядок</th>
								<th scope="col">Товаров</th>
								<th scope="col" class="table__col-actions">Действия</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($categories as $category): ?>
								<tr>
									<td class="table__title">
										<div class="admin-product-cell">
											<?php if ($category['cover'] !== null): ?>
												<?php
												$image         = $category['cover'];
												$imageAlt      = $category['name'];
												$imageClass    = 'admin-product-cell__thumb';
												$imageSizes    = '52px';
												$imagePriority = false;
												include ROOT . 'templates/components/responsive-image.tpl';
												?>
											<?php else: ?>
												<div class="admin-product-cell__thumb" aria-hidden="true"></div>
											<?php endif; ?>
											<a class="admin-product-cell__title" href="<?= HOST ?>admin/categories/<?= (int)$category['id'] ?>/edit">
												<?= e($category['name']) ?>
											</a>
										</div>
									</td>
									<td><span class="data"><?= e($category['slug']) ?></span></td>
									<td class="tabular-nums"><?= (int)$category['sort_order'] ?></td>
									<td class="tabular-nums"><?= (int)$category['products_count'] ?></td>
									<td class="table__actions">
										<a class="btn btn--secondary btn--sm" href="<?= HOST ?>admin/categories/<?= (int)$category['id'] ?>/edit">Изменить</a>

										<form class="inline-form" method="post"
											action="<?= HOST ?>admin/categories/<?= (int)$category['id'] ?>/delete"
											data-confirm="Удалить категорию «<?= e($category['name']) ?>»?">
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
