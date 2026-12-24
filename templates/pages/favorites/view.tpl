<?php
$pageTitle       = 'Избранное — NORDWAY';
$pageDescription = 'Отложенные товары NORDWAY: туристическое снаряжение, к которому вы хотите вернуться.';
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
						<span class="breadcrumbs__current" aria-current="page">Избранное</span>
					</li>
				</ol>
			</nav>

			<section class="favorites-page" aria-labelledby="favorites-heading">
				<header class="favorites-head">
					<h1 class="favorites-head__title" id="favorites-heading">Избранное</h1>
					<?php if ($productsCount > 0): ?>
						<span class="favorites-head__count"><?= (int)$productsCount ?> <?= e(pluralRu($productsCount, 'товар', 'товара', 'товаров')) ?></span>
					<?php endif; ?>
				</header>

				<?php if ($productsCount === 0): ?>
					<div class="catalog-empty">
						<h2 class="catalog-empty__title">В избранном пока нет товаров</h2>
						<p class="catalog-empty__desc">Нажмите на сердце у товара в каталоге, чтобы вернуться к нему позже.</p>
						<a class="btn btn--primary" href="<?= HOST ?>catalog">Перейти в каталог</a>
					</div>
				<?php else: ?>
					<div class="products-grid">
						<?php foreach ($products as $index => $product): ?>
							<?php
							$cardPriority = $index < 4;
							include ROOT . 'templates/components/product-card.tpl';
							?>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</section>
		</div>
	</main>

	<?php include ROOT . 'templates/partials/footer.tpl'; ?>
</body>

</html>
