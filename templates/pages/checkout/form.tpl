<?php
$pageTitle       = 'Оформление заказа — NORDWAY';
$pageDescription = 'Оформление заказа в интернет-магазине туристического снаряжения NORDWAY.';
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
						<a class="breadcrumbs__link" href="<?= HOST ?>cart">Корзина</a>
						<svg class="icon icon--xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
							<path d="M9 18l6-6-6-6"></path>
						</svg>
					</li>
					<li class="breadcrumbs__item">
						<span class="breadcrumbs__current" aria-current="page">Оформление заказа</span>
					</li>
				</ol>
			</nav>

			<section class="store-section store-section--compact-top" aria-labelledby="checkout-heading">
				<header class="cart-head">
					<h1 class="cart-head__title" id="checkout-heading">Оформление заказа</h1>
					<a class="btn btn--ghost btn--sm" href="<?= HOST ?>cart">Вернуться в корзину</a>
				</header>

				<?php if (!empty($errors)): ?>
					<div class="alert alert--error" role="alert">
						<svg class="alert__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
							<circle cx="12" cy="12" r="9"></circle>
							<path d="M12 8v5M12 16h.01"></path>
						</svg>
						<div class="alert__content">Проверьте поля формы — некоторые данные не заполнены или указаны с ошибкой.</div>
					</div>
				<?php endif; ?>

				<div class="cart-layout">
					<form class="checkout-form" id="checkout-form" method="post" action="<?= HOST ?>checkout" novalidate>
						<?= csrfField() ?>

						<fieldset class="checkout-section">
							<legend class="checkout-section__legend">Контактные данные</legend>

							<div class="checkout-fields">
								<div class="field checkout-fields__full">
									<label class="field__label" for="checkout-name">Имя и фамилия</label>
									<input class="input<?= isset($errors['customer_name']) ? ' input--error' : '' ?>"
										id="checkout-name"
										type="text"
										name="customer_name"
										value="<?= e($input['customer_name']) ?>"
										maxlength="100"
										autocomplete="name"
										required
										<?= isset($errors['customer_name']) ? 'aria-invalid="true" aria-describedby="checkout-name-error"' : '' ?>>
									<?php if (isset($errors['customer_name'])): ?>
										<span class="field__error" id="checkout-name-error" role="alert"><?= e($errors['customer_name']) ?></span>
									<?php endif; ?>
								</div>

								<div class="field">
									<label class="field__label" for="checkout-phone">Телефон</label>
									<input class="input<?= isset($errors['phone']) ? ' input--error' : '' ?>"
										id="checkout-phone"
										type="tel"
										name="phone"
										value="<?= e($input['phone']) ?>"
										placeholder="+7 (999) 123-45-67"
										autocomplete="tel"
										required
										aria-describedby="<?= isset($errors['phone']) ? 'checkout-phone-error ' : '' ?>checkout-phone-hint"
										<?= isset($errors['phone']) ? 'aria-invalid="true"' : '' ?>>
									<span class="field__hint" id="checkout-phone-hint">Для подтверждения сборки и доставки</span>
									<?php if (isset($errors['phone'])): ?>
										<span class="field__error" id="checkout-phone-error" role="alert"><?= e($errors['phone']) ?></span>
									<?php endif; ?>
								</div>

								<div class="field">
									<label class="field__label" for="checkout-email">Email</label>
									<input class="input<?= isset($errors['email']) ? ' input--error' : '' ?>"
										id="checkout-email"
										type="email"
										name="email"
										value="<?= e($input['email']) ?>"
										placeholder="name@example.com"
										autocomplete="email"
										required
										<?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="checkout-email-error"' : '' ?>>
									<?php if (isset($errors['email'])): ?>
										<span class="field__error" id="checkout-email-error" role="alert"><?= e($errors['email']) ?></span>
									<?php endif; ?>
								</div>
							</div>
						</fieldset>

						<fieldset class="checkout-section">
							<legend class="checkout-section__legend">Способ доставки</legend>

							<div class="checkout-options">
								<?php foreach ($deliveryMethods as $key => $method): ?>
									<?php $isChecked = $input['delivery_method'] === $key; ?>
									<label class="checkout-option">
										<span class="control checkout-option__control">
											<input class="control__input"
												type="radio"
												name="delivery_method"
												value="<?= e($key) ?>"<?= $isChecked ? ' checked' : '' ?>>
											<span class="checkout-option__text">
												<span class="checkout-option__title"><?= e($method['label']) ?></span>
												<span class="checkout-option__desc"><?= e($method['description']) ?></span>
											</span>
										</span>
										<span class="checkout-option__price">
											<?= (int)$method['price'] === 0 ? 'Бесплатно' : e(formatPrice((int)$method['price'])) ?>
										</span>
									</label>
								<?php endforeach; ?>
							</div>

							<?php if (isset($errors['delivery_method'])): ?>
								<span class="field__error" role="alert"><?= e($errors['delivery_method']) ?></span>
							<?php endif; ?>

							<div class="field">
								<label class="field__label" for="checkout-address">Адрес доставки</label>
								<input class="input<?= isset($errors['delivery_address']) ? ' input--error' : '' ?>"
									id="checkout-address"
									type="text"
									name="delivery_address"
									value="<?= e($input['delivery_address']) ?>"
									maxlength="300"
									placeholder="Город, улица, дом, квартира"
									autocomplete="street-address"
									aria-describedby="<?= isset($errors['delivery_address']) ? 'checkout-address-error ' : '' ?>checkout-address-hint"
									<?= isset($errors['delivery_address']) ? 'aria-invalid="true"' : '' ?>>
								<span class="field__hint" id="checkout-address-hint">Обязательно при выборе курьерской доставки</span>
								<?php if (isset($errors['delivery_address'])): ?>
									<span class="field__error" id="checkout-address-error" role="alert"><?= e($errors['delivery_address']) ?></span>
								<?php endif; ?>
							</div>
						</fieldset>

						<fieldset class="checkout-section">
							<legend class="checkout-section__legend">Способ оплаты</legend>

							<div class="checkout-options">
								<?php foreach ($paymentMethods as $key => $method): ?>
									<?php
									$isEnabled = !empty($method['enabled']);
									$isChecked = $isEnabled && $input['payment_method'] === $key;
									?>
									<label class="checkout-option<?= !$isEnabled ? ' checkout-option--disabled' : '' ?>">
										<span class="control checkout-option__control">
											<input class="control__input"
												type="radio"
												name="payment_method"
												value="<?= e($key) ?>"<?= $isChecked ? ' checked' : '' ?><?= !$isEnabled ? ' disabled' : '' ?>>
											<span class="checkout-option__text">
												<span class="checkout-option__title"><?= e($method['label']) ?></span>
												<span class="checkout-option__desc"><?= e($method['description']) ?></span>
											</span>
										</span>
										<?php if ($method['badge'] !== ''): ?>
											<span class="badge badge--sm"><?= e($method['badge']) ?></span>
										<?php endif; ?>
									</label>
								<?php endforeach; ?>
							</div>

							<?php if (isset($errors['payment_method'])): ?>
								<span class="field__error" role="alert"><?= e($errors['payment_method']) ?></span>
							<?php endif; ?>
						</fieldset>

						<fieldset class="checkout-section">
							<legend class="checkout-section__legend">Комментарий к заказу</legend>

							<div class="field">
								<label class="field__label" for="checkout-comment">Пожелания по доставке или получению</label>
								<textarea class="input<?= isset($errors['comment']) ? ' input--error' : '' ?>"
									id="checkout-comment"
									name="comment"
									rows="3"
									maxlength="1000"
									placeholder="Необязательно: удобное время доставки, код домофона"
									<?= isset($errors['comment']) ? 'aria-invalid="true" aria-describedby="checkout-comment-error"' : '' ?>><?= e($input['comment']) ?></textarea>
								<?php if (isset($errors['comment'])): ?>
									<span class="field__error" id="checkout-comment-error" role="alert"><?= e($errors['comment']) ?></span>
								<?php endif; ?>
							</div>
						</fieldset>
					</form>

					<aside class="order-summary cart-summary" aria-label="Состав и итог заказа">
						<h2 class="order-summary__title">Ваш заказ</h2>

						<ul class="checkout-summary-items">
							<?php foreach ($items as $item): ?>
								<li class="checkout-summary-items__row">
									<div class="checkout-summary-items__name">
										<span><?= e($item['name']) ?></span>
										<span class="checkout-summary-items__qty">× <?= (int)$item['quantity'] ?></span>
										<?php if ($item['variant_label'] !== ''): ?>
											<div class="text-small"><?= e($item['variant_label']) ?></div>
										<?php endif; ?>
									</div>
									<span class="checkout-summary-items__price"><?= e(formatPrice((int)$item['line_total'])) ?></span>
								</li>
							<?php endforeach; ?>
						</ul>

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

						<div class="order-summary__row">
							<span>Доставка</span>
							<span><?= $deliveryPrice === 0 ? 'Бесплатно' : e(formatPrice($deliveryPrice)) ?></span>
						</div>

						<div class="order-summary__row order-summary__total">
							<span>Итого</span>
							<span><?= e(formatPrice($grandTotal)) ?></span>
						</div>

						<button class="btn btn--primary btn--lg btn--full" type="submit" form="checkout-form">Подтвердить заказ</button>
					</aside>
				</div>
			</section>
		</div>
	</main>

	<?php include ROOT . 'templates/partials/footer.tpl'; ?>
</body>

</html>
