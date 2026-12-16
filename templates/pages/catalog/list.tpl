<?php
$isCategory      = $activeCategory !== null;
$heading         = $isCategory ? (string)$activeCategory['name'] : 'Каталог снаряжения';
$subtitle        = ($isCategory && $activeCategory['description'] !== '')
	? (string)$activeCategory['description']
	: 'Снаряжение NORDWAY для треккинга, кемпинга и автономных маршрутов.';
$productsCount   = count($products);
$pageTitle       = ($isCategory ? $activeCategory['name'] . ' — Каталог' : 'Каталог снаряжения') . ' — NORDWAY';
$pageDescription = $subtitle;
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
					<?php if ($isCategory): ?>
						<li class="breadcrumbs__item">
							<a class="breadcrumbs__link" href="<?= HOST ?>catalog">Каталог</a>
							<svg class="icon icon--xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
								<path d="M9 18l6-6-6-6"></path>
							</svg>
						</li>
						<li class="breadcrumbs__item">
							<span class="breadcrumbs__current" aria-current="page"><?= e($activeCategory['name']) ?></span>
						</li>
					<?php else: ?>
						<li class="breadcrumbs__item">
							<span class="breadcrumbs__current" aria-current="page">Каталог снаряжения</span>
						</li>
					<?php endif; ?>
				</ol>
			</nav>

			<header class="catalog-hero">
				<div>
					<h1 class="catalog-hero__title"><?= e($heading) ?></h1>
					<p class="catalog-hero__subtitle"><?= e($subtitle) ?></p>
				</div>
				<span class="catalog-hero__count" data-catalog-count aria-live="polite">
					<?= (int)$productsCount ?> <?= e(pluralRu($productsCount, 'товар', 'товара', 'товаров')) ?>
				</span>
			</header>

			<div class="catalog-layout">
				<aside class="catalog-sidebar catalog-sidebar--static" aria-label="Категории каталога">
					<div class="catalog-filters">
						<div class="catalog-filters__group">
							<h2 class="catalog-filters__heading">Категория</h2>
							<ul class="catalog-sidebar__cats">
								<li>
									<a class="catalog-sidebar__cat-btn" href="<?= HOST ?>catalog"<?= !$isCategory ? ' aria-current="page"' : '' ?>>
										<span>Все категории</span>
										<span class="catalog-sidebar__cat-count"><?= (int)$totalPublishedCount ?></span>
									</a>
								</li>
								<?php foreach ($categories as $category): ?>
									<?php $isCurrent = $isCategory && (int)$activeCategory['id'] === (int)$category['id']; ?>
									<li>
										<a class="catalog-sidebar__cat-btn" href="<?= HOST ?>catalog/<?= e($category['slug']) ?>"<?= $isCurrent ? ' aria-current="page"' : '' ?>>
											<span><?= e($category['name']) ?></span>
											<span class="catalog-sidebar__cat-count"><?= (int)$category['published_count'] ?></span>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>
					</div>
				</aside>

				<section class="catalog-content" aria-label="Список товаров">
					<?php if (empty($products)): ?>
						<div class="catalog-empty">
							<h2 class="catalog-empty__title">В этом разделе пока нет товаров</h2>
							<p class="catalog-empty__desc">
								<?php if ($isCategory): ?>
									В категории «<?= e($activeCategory['name']) ?>» пока нет опубликованных позиций. Посмотрите весь каталог.
								<?php else: ?>
									Каталог скоро наполнится снаряжением NORDWAY.
								<?php endif; ?>
							</p>
							<?php if ($isCategory): ?>
								<a class="btn btn--primary" href="<?= HOST ?>catalog">Весь каталог</a>
							<?php endif; ?>
						</div>
					<?php else: ?>
						<div class="catalog-grid">
							<?php foreach ($products as $index => $product): ?>
								<?php
								$cardPriority = $index < 3;
								include ROOT . 'templates/components/product-card.tpl';
								?>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</section>
			</div>
		</div>
	</main>

	<?php include ROOT . 'templates/partials/footer.tpl'; ?>
</body>

</html>
