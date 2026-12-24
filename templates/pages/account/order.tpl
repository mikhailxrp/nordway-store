<?php
$pageTitle       = 'Заказ ' . $order['number'] . ' — Личный кабинет NORDWAY';
$pageDescription = 'Состав и статус заказа ' . $order['number'] . ' в интернет-магазине NORDWAY.';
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
						<a class="breadcrumbs__link" href="<?= HOST ?>account">Личный кабинет</a>
						<svg class="icon icon--xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
							<path d="M9 18l6-6-6-6"></path>
						</svg>
					</li>
					<li class="breadcrumbs__item">
						<span class="breadcrumbs__current data" aria-current="page"><?= e((string)$order['number']) ?></span>
					</li>
				</ol>
			</nav>

			<section class="store-section store-section--compact-top account-page" aria-labelledby="account-order-heading">
				<div class="account-layout">
					<?php include ROOT . 'templates/components/account-pass.tpl'; ?>

					<div class="account-main">
						<header class="account-main__head account-main__head--split">
							<div>
								<h1 class="account-main__title" id="account-order-heading">
									Заказ <span class="data"><?= e((string)$order['number']) ?></span>
								</h1>
								<div class="account-main__meta">
									<span class="tabular-nums">Оформлен <?= e(formatUtcDateTime((string)$order['created_at'])) ?></span>
									<span class="badge <?= e($statusInfo['badge']) ?>"><?= e($statusInfo['label']) ?></span>
								</div>
							</div>
							<a class="btn btn--secondary btn--sm" href="<?= HOST ?>account">Все заказы</a>
						</header>

						<div class="account-order-layout">
							<div class="account-order-items">
								<?php foreach ($items as $item): ?>
									<article class="cart-item account-order-item">
										<div class="cart-item__thumb">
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
										</div>

										<div class="cart-item__info">
											<h2 class="cart-item__title">
												<?php if ($item['product_is_published'] && $item['product_slug'] !== ''): ?>
													<a class="cart-item__title-link" href="<?= HOST ?>product/<?= e($item['product_slug']) ?>">
														<?= e($item['name']) ?>
													</a>
												<?php else: ?>
													<span><?= e($item['name']) ?></span>
												<?php endif; ?>
											</h2>
											<?php if ($item['variant_label'] !== ''): ?>
												<div class="text-small"><?= e($item['variant_label']) ?></div>
											<?php endif; ?>
											<div class="cart-item__meta">
												<span class="data"><?= e($item['sku']) ?></span>
												<span><?= e(formatPrice($item['price'])) ?> × <?= (int)$item['quantity'] ?> шт.</span>
											</div>
											<?php if ($item['can_review']): ?>
												<div class="account-order-item__review">
													<a class="account-order-item__review-link" href="<?= HOST ?>account/reviews/<?= (int)$item['product_id'] ?>"
														aria-label="<?= e(($item['review_status'] !== null ? 'Мой отзыв: ' : 'Оставить отзыв: ') . $item['name']) ?>"><?= $item['review_status'] !== null ? 'Мой отзыв' : 'Оставить отзыв' ?></a>
													<?php if ($item['review_status'] !== null): ?>
														<span class="badge badge--sm <?= e($item['review_status']['badge']) ?>"><?= e($item['review_status']['label']) ?></span>
													<?php endif; ?>
												</div>
											<?php endif; ?>
										</div>

										<span class="cart-item__total"><?= e(formatPrice($item['line_total'])) ?></span>
									</article>
								<?php endforeach; ?>
							</div>

							<aside class="account-order-side" aria-label="Итоги и параметры доставки">
								<div class="order-summary">
									<h2 class="order-summary__title">Итого по заказу</h2>
									<div class="order-summary__row">
										<span>Товары</span>
										<span><?= e(formatPrice((int)$order['items_total'])) ?></span>
									</div>
									<div class="order-summary__row">
										<span>Доставка (<?= e($deliveryLabel) ?>)</span>
										<span><?= (int)$order['delivery_price'] === 0 ? 'Бесплатно' : e(formatPrice((int)$order['delivery_price'])) ?></span>
									</div>
									<div class="order-summary__row order-summary__total">
										<span>Итого</span>
										<span><?= e(formatPrice((int)$order['total'])) ?></span>
									</div>
								</div>

								<div class="card card--flat account-order-meta">
									<h2 class="account-order-meta__title">Получение и контакты</h2>
									<dl class="account-order-meta__list">
										<div class="account-order-meta__row">
											<dt>Получатель</dt>
											<dd><?= e((string)$order['customer_name']) ?></dd>
										</div>
										<div class="account-order-meta__row">
											<dt>Телефон</dt>
											<dd class="tabular-nums"><?= e((string)$order['phone']) ?></dd>
										</div>
										<div class="account-order-meta__row">
											<dt>Email</dt>
											<dd><?= e((string)$order['email']) ?></dd>
										</div>
										<div class="account-order-meta__row">
											<dt>Доставка</dt>
											<dd><?= e($deliveryLabel) ?></dd>
										</div>
										<?php if ((string)$order['delivery_address'] !== ''): ?>
											<div class="account-order-meta__row">
												<dt>Адрес</dt>
												<dd><?= e((string)$order['delivery_address']) ?></dd>
											</div>
										<?php endif; ?>
										<div class="account-order-meta__row">
											<dt>Оплата</dt>
											<dd><?= e($paymentLabel) ?></dd>
										</div>
										<?php if ((string)$order['comment'] !== ''): ?>
											<div class="account-order-meta__row">
												<dt>Комментарий</dt>
												<dd><?= nl2br(e((string)$order['comment'])) ?></dd>
											</div>
										<?php endif; ?>
									</dl>
								</div>
							</aside>
						</div>
					</div>
				</div>
			</section>
		</div>
	</main>

	<?php include ROOT . 'templates/partials/footer.tpl'; ?>
</body>

</html>
