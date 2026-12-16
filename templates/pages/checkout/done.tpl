<?php
$pageTitle       = 'Заказ №' . $order['number'] . ' оформлен — NORDWAY';
$pageDescription = 'Подтверждение оформленного заказа в интернет-магазине NORDWAY.';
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
						<span class="breadcrumbs__current" aria-current="page">Заказ оформлен</span>
					</li>
				</ol>
			</nav>

			<section class="store-section store-section--compact-top" aria-labelledby="checkout-done-heading">
				<div class="checkout-done">
					<div class="checkout-done__icon" aria-hidden="true">
						<svg class="icon icon--lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
							<path d="M20 6L9 17l-5-5"></path>
						</svg>
					</div>

					<h1 class="checkout-done__title" id="checkout-done-heading">
						Спасибо, заказ №<span class="data"><?= e((string)$order['number']) ?></span> оформлен
					</h1>

					<p class="checkout-done__lead">
						Заказ принят в обработку. Менеджер свяжется с вами для подтверждения деталей получения.
					</p>

					<dl class="checkout-done__details">
						<div class="checkout-done__row">
							<dt class="checkout-done__term">Номер заказа</dt>
							<dd class="checkout-done__value data"><?= e((string)$order['number']) ?></dd>
						</div>
						<div class="checkout-done__row">
							<dt class="checkout-done__term">Товары</dt>
							<dd class="checkout-done__value"><?= e(formatPrice((int)$order['items_total'])) ?></dd>
						</div>
						<div class="checkout-done__row">
							<dt class="checkout-done__term">Доставка</dt>
							<dd class="checkout-done__value">
								<?= e($deliveryLabel) ?>
								(<?= (int)$order['delivery_price'] === 0 ? 'бесплатно' : e(formatPrice((int)$order['delivery_price'])) ?>)
							</dd>
						</div>
						<div class="checkout-done__row">
							<dt class="checkout-done__term">Оплата</dt>
							<dd class="checkout-done__value"><?= e($paymentLabel) ?></dd>
						</div>
						<div class="checkout-done__row checkout-done__row--total">
							<dt class="checkout-done__term">Итого к оплате</dt>
							<dd class="checkout-done__value"><?= e(formatPrice((int)$order['total'])) ?></dd>
						</div>
					</dl>

					<div class="checkout-done__actions">
						<a class="btn btn--primary btn--lg" href="<?= HOST ?>catalog">В каталог</a>
						<a class="btn btn--secondary btn--lg" href="<?= HOST ?>">На главную</a>
					</div>
				</div>
			</section>
		</div>
	</main>

	<?php include ROOT . 'templates/partials/footer.tpl'; ?>
</body>

</html>
