<?php
$pageTitle       = 'Корзина — NORDWAY';
$pageDescription = 'Корзина покупок интернет-магазина туристического снаряжения NORDWAY.';
$items           = $cart['items'];
$itemsCount      = (int)$cart['items_count'];
$itemsTotal      = (int)$cart['items_total'];
$totalWeightG    = (int)$cart['total_weight_g'];
$hasWeight       = !empty($cart['has_weight']);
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
						<span class="breadcrumbs__current" aria-current="page">Корзина</span>
					</li>
				</ol>
			</nav>

			<section class="store-section store-section--compact-top" aria-labelledby="cart-heading">
				<header class="cart-head">
					<h1 class="cart-head__title" id="cart-heading">Корзина</h1>
					<?php if ($itemsCount > 0): ?>
						<span class="cart-head__count">
							<?= (int)$itemsCount ?> <?= e(pluralRu($itemsCount, 'товар', 'товара', 'товаров')) ?>
						</span>
					<?php endif; ?>
				</header>

				<?php if (empty($items)): ?>
					<div class="empty-state">
						<p class="empty-state__text">В корзине пока нет товаров. Выберите снаряжение в каталоге для вашего маршрута.</p>
						<div class="empty-state__action">
							<a class="btn btn--primary" href="<?= HOST ?>catalog">Перейти в каталог</a>
						</div>
					</div>
				<?php else: ?>
					<div class="cart-layout">
						<div class="cart-list">
							<?php foreach ($items as $item): ?>
								<?php $productUrl = HOST . 'product/' . $item['slug']; ?>
								<article class="cart-item cart-item--page">
									<a class="cart-item__thumb" href="<?= e($productUrl) ?>">
										<?php if ($item['cover'] !== null): ?>
											<?php
											$image         = $item['cover'];
											$imageAlt      = $item['name'];
											$imageClass    = 'cart-item__img';
											$imageSizes    = '76px';
											$imagePriority = false;
											include ROOT . 'templates/components/responsive-image.tpl';
											?>
										<?php else: ?>
											<svg class="icon icon--lg" viewBox="0 0 32 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
												<path d="M2 21L11 5l6 9 4-6 9 13"></path>
											</svg>
										<?php endif; ?>
									</a>

									<div class="cart-item__info">
										<h2 class="cart-item__title">
											<a class="cart-item__title-link" href="<?= e($productUrl) ?>"><?= e($item['name']) ?></a>
										</h2>
										<?php if ($item['variant_label'] !== ''): ?>
											<div class="text-small"><?= e($item['variant_label']) ?></div>
										<?php endif; ?>
										<div class="cart-item__meta">
											<span class="data"><?= e($item['sku']) ?></span>
											<span><?= e(formatPrice((int)$item['price'])) ?> / шт.</span>
											<?php if ($item['weight_g'] !== null): ?>
												<span>Вес: <?= e(formatWeightGrams((int)$item['weight_g'])) ?></span>
											<?php endif; ?>
										</div>
									</div>

									<form class="cart-item__qty" method="post" action="<?= HOST ?>cart/update">
										<?= csrfField() ?>
										<input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>">
										<input type="hidden" name="variant_id" value="<?= (int)$item['variant_id'] ?>">
										<div class="counter-input">
											<button class="counter-input__btn"
												type="submit"
												name="quantity"
												value="<?= (int)max(1, (int)$item['quantity'] - 1) ?>"<?= (int)$item['quantity'] <= 1 ? ' disabled' : '' ?>
												aria-label="Уменьшить количество товара «<?= e($item['name']) ?>»">−</button>
											<span class="counter-input__value" aria-label="Количество"><?= (int)$item['quantity'] ?></span>
											<button class="counter-input__btn"
												type="submit"
												name="quantity"
												value="<?= (int)min(CART_MAX_ITEM_QTY, (int)$item['quantity'] + 1) ?>"<?= (int)$item['quantity'] >= CART_MAX_ITEM_QTY ? ' disabled' : '' ?>
												aria-label="Увеличить количество товара «<?= e($item['name']) ?>»">+</button>
										</div>
									</form>

									<span class="cart-item__total"><?= e(formatPrice((int)$item['line_total'])) ?></span>

									<form class="cart-item__remove" method="post" action="<?= HOST ?>cart/remove">
										<?= csrfField() ?>
										<input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>">
										<input type="hidden" name="variant_id" value="<?= (int)$item['variant_id'] ?>">
										<button class="btn btn--ghost btn--icon" type="submit" aria-label="Удалить «<?= e($item['name']) ?>» из корзины">
											<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
												<path d="M18 6L6 18M6 6l12 12"></path>
											</svg>
										</button>
									</form>
								</article>
							<?php endforeach; ?>

							<div class="cart-list__footer">
								<a class="btn btn--secondary" href="<?= HOST ?>catalog">Продолжить покупки</a>
							</div>
						</div>

						<aside class="order-summary cart-summary" aria-label="Итог заказа">
							<h2 class="order-summary__title">Ваш заказ</h2>
							<div class="order-summary__row">
								<span>Товары (<?= (int)$itemsCount ?> шт.)</span>
								<span><?= e(formatPrice($itemsTotal)) ?></span>
							</div>
							<?php if ($hasWeight): ?>
								<div class="order-summary__row">
									<span>Общий вес снаряжения</span>
									<span><?= e(formatWeightGrams($totalWeightG)) ?></span>
								</div>
							<?php endif; ?>
							<div class="order-summary__row order-summary__total">
								<span>Итого</span>
								<span><?= e(formatPrice($itemsTotal)) ?></span>
							</div>
							<a class="btn btn--primary btn--lg btn--full" href="<?= HOST ?>checkout">Оформить заказ</a>
						</aside>
					</div>
				<?php endif; ?>
			</section>

			<?php renderTemplate('components/related-products.tpl', ['relatedProducts' => $relatedProducts]); ?>
		</div>
	</main>

	<?php include ROOT . 'templates/partials/footer.tpl'; ?>
</body>

</html>
