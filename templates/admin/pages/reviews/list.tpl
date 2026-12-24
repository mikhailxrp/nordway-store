<?php
$pageTitle    = 'Отзывы — Панель управления NORDWAY';
$pendingCount = (int)$filters['pending']['count'];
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
				<h1 class="admin-page-head__title">Отзывы</h1>
				<p class="admin-page-head__subtitle">
					<?php if ($pendingCount > 0): ?>
						Ждут проверки: <span class="data"><?= $pendingCount ?></span>
					<?php else: ?>
						Все отзывы проверены
					<?php endif; ?>
				</p>
			</div>
		</header>

		<section class="admin-panel" aria-label="Список отзывов">
			<nav class="admin-reviews-filter" aria-label="Фильтр по статусу">
				<?php foreach ($filters as $filterKey => $filter): ?>
					<a class="chip<?= $filterKey === $activeFilter ? ' chip--active' : '' ?>"
						href="<?= HOST ?>admin/reviews?status=<?= e($filterKey) ?>"
						<?= $filterKey === $activeFilter ? 'aria-current="page"' : '' ?>>
						<?= e($filter['label']) ?>
						<span class="tabular-nums"><?= (int)$filter['count'] ?></span>
					</a>
				<?php endforeach; ?>
			</nav>

			<?php if (empty($reviews)): ?>
				<div class="empty-state">
					<p class="empty-state__text">
						<?= $activeFilter === 'pending' ? 'Новых отзывов нет. Когда покупатель оценит товар, отзыв появится здесь.' : 'Отзывов с таким статусом нет.' ?>
					</p>
				</div>
			<?php else: ?>
				<ul class="admin-reviews">
					<?php foreach ($reviews as $review): ?>
						<?php
						$statusKey  = (string)$review['status'];
						$statusInfo = $statuses[$statusKey];
						?>
						<li class="admin-reviews__item">
							<div class="admin-reviews__main">
								<div class="admin-reviews__head">
									<?php if (!empty($review['product_is_published'])): ?>
										<a class="admin-list__title" href="<?= HOST ?>product/<?= e($review['product_slug']) ?>" target="_blank" rel="noopener noreferrer"><?= e($review['product_name']) ?></a>
									<?php else: ?>
										<span class="admin-list__title"><?= e($review['product_name']) ?></span>
									<?php endif; ?>
									<span class="badge <?= e($statusInfo['badge']) ?>"><?= e($statusInfo['label']) ?></span>
								</div>

								<div class="admin-reviews__meta">
									<span class="admin-reviews__rating">
										<?php
										$ratingValue = (int)$review['rating'];
										include ROOT . 'templates/components/rating-stars.tpl';
										?>
										<span><?= (int)$review['rating'] ?> из 5</span>
									</span>
									<span><?= e($review['author_name']) ?></span>
									<span class="admin-reviews__email"><?= e($review['user_email']) ?></span>
									<span class="tabular-nums"><?= e(formatUtcDateTime((string)$review['created_at'])) ?></span>
									<?php if ($review['updated_at'] !== $review['created_at']): ?>
										<span class="tabular-nums">изменён <?= e(formatUtcDateTime((string)$review['updated_at'])) ?></span>
									<?php endif; ?>
								</div>

								<p class="admin-reviews__body"><?= nl2br(e($review['body'])) ?></p>
							</div>

							<div class="admin-reviews__actions">
								<form class="admin-reviews__form" method="post" action="<?= HOST ?>admin/reviews/<?= (int)$review['id'] ?>/status">
									<?= csrfField() ?>
									<input type="hidden" name="filter" value="<?= e($activeFilter) ?>">
									<input type="hidden" name="updated_at" value="<?= e($review['updated_at']) ?>">
									<?php if ($statusKey !== 'approved'): ?>
										<button class="btn btn--primary btn--sm" type="submit" name="status" value="approved">Одобрить</button>
									<?php endif; ?>
									<?php if ($statusKey !== 'rejected'): ?>
										<button class="btn btn--secondary btn--sm" type="submit" name="status" value="rejected">Отклонить</button>
									<?php endif; ?>
								</form>
								<form class="admin-reviews__form" method="post"
									action="<?= HOST ?>admin/reviews/<?= (int)$review['id'] ?>/delete"
									data-confirm="Удалить отзыв о товаре «<?= e($review['product_name']) ?>»? Восстановить его будет нельзя.">
									<?= csrfField() ?>
									<input type="hidden" name="filter" value="<?= e($activeFilter) ?>">
									<button class="btn btn--danger btn--sm" type="submit">Удалить</button>
								</form>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>
	</main>

	<?php include ROOT . 'templates/admin/partials/footer.tpl'; ?>
</body>

</html>
