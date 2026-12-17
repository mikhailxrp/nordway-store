<?php
$pageTitle       = 'Профиль и доставка — Личный кабинет NORDWAY';
$pageDescription = 'Контакты и адрес доставки покупателя NORDWAY для быстрого оформления заказа.';

$fieldIds = [
	'name'             => 'profile-name',
	'phone'            => 'profile-phone',
	'delivery_address' => 'profile-address',
];

$missingLabels = [];
foreach ($readiness['steps'] as $step) {
	if (!$step['done']) {
		$missingLabels[] = mb_strtolower($step['label']);
	}
}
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
						<span class="breadcrumbs__current" aria-current="page">Профиль и доставка</span>
					</li>
				</ol>
			</nav>

			<section class="store-section store-section--compact-top account-page" aria-labelledby="account-profile-heading">
				<div class="account-layout">
					<?php include ROOT . 'templates/components/account-pass.tpl'; ?>

					<div class="account-main">
						<header class="account-main__head">
							<h1 class="account-main__title" id="account-profile-heading">Профиль и доставка</h1>
							<p class="account-main__lead">Заполните один раз — при оформлении заказа контакты и адрес подставятся сами.</p>
						</header>

						<section class="account-route<?= $readiness['is_ready'] ? ' account-route--ready' : '' ?>" aria-labelledby="account-route-heading">
							<div class="account-route__head">
								<h2 class="account-route__title" id="account-route-heading">Готовность к быстрому заказу</h2>
								<span class="account-route__count tabular-nums"><?= (int)$readiness['done_count'] ?> из <?= (int)$readiness['total'] ?></span>
							</div>

							<ol class="account-route__steps">
								<?php foreach ($readiness['steps'] as $step): ?>
									<li class="account-route__step<?= $step['done'] ? ' account-route__step--done' : '' ?>">
										<span class="account-route__marker" aria-hidden="true">
											<?php if ($step['done']): ?>
												<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M20 6 9 17l-5-5"></path></svg>
											<?php endif; ?>
										</span>
										<?php if ($step['done']): ?>
											<span class="account-route__label"><?= e($step['label']) ?></span>
											<span class="account-route__state">Заполнено</span>
										<?php else: ?>
											<a class="account-route__label account-route__label--link" href="#<?= e($fieldIds[$step['key']]) ?>"><?= e($step['label']) ?></a>
											<span class="account-route__state">Не указано</span>
										<?php endif; ?>
									</li>
								<?php endforeach; ?>
							</ol>

							<p class="account-route__note">
								<?php if ($readiness['is_ready']): ?>
									Всё на месте: следующий заказ оформится в пару кликов.
								<?php else: ?>
									Добавьте <?= e(implode(' и ', $missingLabels)) ?> — и форма заказа заполнится без вас.
								<?php endif; ?>
							</p>
						</section>

						<section class="card card--flat account-panel" aria-labelledby="account-contacts-heading">
							<h2 class="account-panel__title" id="account-contacts-heading">Контакты и адрес</h2>

							<form class="account-profile-form" method="post" action="<?= HOST ?>account/profile" novalidate>
								<?= csrfField() ?>

								<div class="account-profile-form__grid">
									<div class="field">
										<label class="field__label" for="profile-name">Имя получателя</label>
										<input class="input<?= isset($errors['name']) ? ' input--error' : '' ?>"
											id="profile-name"
											type="text"
											name="name"
											value="<?= e($input['name']) ?>"
											maxlength="100"
											autocomplete="name"
											required
											<?= isset($errors['name']) ? 'aria-invalid="true" aria-describedby="profile-name-error"' : '' ?>>
										<?php if (isset($errors['name'])): ?>
											<span class="field__error" id="profile-name-error" role="alert"><?= e($errors['name']) ?></span>
										<?php endif; ?>
									</div>

									<div class="field">
										<label class="field__label" for="profile-phone">Телефон</label>
										<input class="input<?= isset($errors['phone']) ? ' input--error' : '' ?>"
											id="profile-phone"
											type="tel"
											name="phone"
											value="<?= e($input['phone']) ?>"
											maxlength="30"
											placeholder="+7 999 123-45-67"
											autocomplete="tel"
											aria-describedby="<?= isset($errors['phone']) ? 'profile-phone-error ' : '' ?>profile-phone-hint"
											<?= isset($errors['phone']) ? 'aria-invalid="true"' : '' ?>>
										<span class="field__hint" id="profile-phone-hint">Курьер позвонит по нему перед доставкой</span>
										<?php if (isset($errors['phone'])): ?>
											<span class="field__error" id="profile-phone-error" role="alert"><?= e($errors['phone']) ?></span>
										<?php endif; ?>
									</div>

									<div class="field account-profile-form__wide">
										<label class="field__label" for="profile-address">Адрес доставки</label>
										<input class="input<?= isset($errors['delivery_address']) ? ' input--error' : '' ?>"
											id="profile-address"
											type="text"
											name="delivery_address"
											value="<?= e($input['delivery_address']) ?>"
											maxlength="300"
											placeholder="Город, улица, дом, квартира"
											autocomplete="street-address"
											aria-describedby="<?= isset($errors['delivery_address']) ? 'profile-address-error ' : '' ?>profile-address-hint"
											<?= isset($errors['delivery_address']) ? 'aria-invalid="true"' : '' ?>>
										<span class="field__hint" id="profile-address-hint">Подставится при курьерской доставке, его можно поменять в самом заказе</span>
										<?php if (isset($errors['delivery_address'])): ?>
											<span class="field__error" id="profile-address-error" role="alert"><?= e($errors['delivery_address']) ?></span>
										<?php endif; ?>
									</div>
								</div>

								<div class="account-profile-form__actions">
									<button class="btn btn--primary" type="submit">Сохранить контакты</button>
								</div>
							</form>
						</section>

						<section class="card card--flat account-panel" aria-labelledby="account-login-heading">
							<h2 class="account-panel__title" id="account-login-heading">Вход в аккаунт</h2>

							<dl class="account-facts">
								<div class="account-facts__row">
									<dt class="account-facts__label">Email для входа</dt>
									<dd class="account-facts__value"><?= e((string)$user['email']) ?></dd>
								</div>
								<div class="account-facts__row">
									<dt class="account-facts__label">Пароль</dt>
									<dd class="account-facts__value">
										<span class="account-facts__mask" aria-hidden="true">••••••••</span>
										<span class="sr-only">скрыт</span>
										<a class="account-facts__action" href="<?= HOST ?>account/password">Сменить пароль</a>
									</dd>
								</div>
							</dl>
						</section>

						<div class="catalog-planner-cta">
							<div>
								<h2 class="catalog-planner-cta__title">Собираетесь в поход?</h2>
								<p class="catalog-planner-cta__desc">Планировщик подберёт снаряжение под маршрут, сезон и бюджет — останется положить комплект в корзину.</p>
							</div>
							<a class="btn btn--secondary" href="<?= HOST ?>planner">Собрать экипировку</a>
						</div>
					</div>
				</div>
			</section>
		</div>
	</main>

	<?php include ROOT . 'templates/partials/footer.tpl'; ?>
</body>

</html>
