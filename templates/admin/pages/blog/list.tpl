<?php
$pageTitle  = 'Журнал — Панель управления NORDWAY';
$totalCount = count($posts);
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
				<h1 class="admin-page-head__title">Журнал</h1>
				<p class="admin-page-head__subtitle">
					Всего: <span class="data"><?= (int)$totalCount ?></span> <?= e(pluralRu($totalCount, 'статья', 'статьи', 'статей')) ?>
				</p>
			</div>
			<div class="admin-page-head__actions">
				<a class="btn btn--secondary" href="<?= HOST ?>journal" target="_blank" rel="noopener noreferrer">Открыть журнал</a>
				<a class="btn btn--primary" href="<?= HOST ?>admin/blog/create">Новая статья</a>
			</div>
		</header>

		<section class="admin-panel" aria-label="Статьи журнала">
			<?php if (empty($posts)): ?>
				<div class="empty-state">
					<p class="empty-state__text">Статей пока нет. Напишите первую — о маршруте, совете или снаряжении.</p>
					<div class="empty-state__action">
						<a class="btn btn--primary" href="<?= HOST ?>admin/blog/create">Написать статью</a>
					</div>
				</div>
			<?php else: ?>
				<div class="table-scroll">
					<table class="table admin-products-table">
						<caption class="sr-only">Статьи журнала NORDWAY</caption>
						<thead>
							<tr>
								<th scope="col">Статья</th>
								<th scope="col">Рубрика</th>
								<th scope="col">Товары</th>
								<th scope="col">Создана</th>
								<th scope="col">Статус</th>
								<th scope="col" class="table__col-actions">Действия</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($posts as $post): ?>
								<?php $productsCount = (int)$post['products_count']; ?>
								<tr>
									<td class="admin-products-table__product">
										<div class="admin-product-cell">
											<?php if ($post['cover'] !== null): ?>
												<?php
												$image         = $post['cover'];
												$imageAlt      = $post['title'];
												$imageClass    = 'admin-product-cell__thumb';
												$imageSizes    = '52px';
												$imagePriority = false;
												include ROOT . 'templates/components/responsive-image.tpl';
												?>
											<?php else: ?>
												<div class="admin-product-cell__thumb" aria-hidden="true"></div>
											<?php endif; ?>
											<div>
												<a class="admin-product-cell__title" href="<?= HOST ?>admin/blog/<?= (int)$post['id'] ?>/edit">
													<?= e($post['title']) ?>
												</a>
												<div class="admin-product-cell__meta">
													<span class="admin-product-cell__sku"><?= e($post['slug']) ?></span>
												</div>
											</div>
										</div>
									</td>
									<td class="admin-products-table__meta" data-label="Рубрика">
										<?= e($rubrics[$post['rubric']] ?? $post['rubric']) ?>
									</td>
									<td class="tabular-nums admin-products-table__meta" data-label="Товары">
										<?= $productsCount > 0 ? $productsCount : '—' ?>
									</td>
									<td class="tabular-nums admin-products-table__meta" data-label="Создана">
										<?= e(formatUtcDateTime((string)$post['created_at'], 'd.m.Y')) ?>
									</td>
									<td class="admin-products-table__status">
										<?php if ($post['status'] === 'published'): ?>
											<span class="badge badge--success">Опубликована</span>
										<?php else: ?>
											<span class="badge badge--warning">Черновик</span>
										<?php endif; ?>
									</td>
									<td class="table__actions admin-products-table__actions">
										<a class="btn btn--secondary btn--sm" href="<?= HOST ?>admin/blog/<?= (int)$post['id'] ?>/edit">Изменить</a>

										<form class="inline-form" method="post"
											action="<?= HOST ?>admin/blog/<?= (int)$post['id'] ?>/delete"
											data-confirm="Удалить статью «<?= e($post['title']) ?>» вместе с обложкой?">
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
