<?php
$pageTitle       = 'Безопасность — Личный кабинет NORDWAY';
$pageDescription = 'Изменение пароля аккаунта покупателя NORDWAY.';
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
						<span class="breadcrumbs__current" aria-current="page">Безопасность</span>
					</li>
				</ol>
			</nav>

			<section class="store-section store-section--compact-top account-page" aria-labelledby="account-password-heading">
				<div class="account-layout">
					<?php include ROOT . 'templates/components/account-pass.tpl'; ?>

					<div class="account-main">
						<header class="account-main__head">
							<h1 class="account-main__title" id="account-password-heading">Безопасность</h1>
							<p class="account-main__lead">Пароль защищает заказы и адрес доставки. Меняйте его, если входили с чужого устройства.</p>
						</header>

						<section class="card card--flat account-panel" aria-labelledby="account-login-heading">
							<h2 class="account-panel__title" id="account-login-heading">Вход в аккаунт</h2>
							<dl class="account-facts">
								<div class="account-facts__row">
									<dt class="account-facts__label">Email для входа</dt>
									<dd class="account-facts__value"><?= e((string)$user['email']) ?></dd>
								</div>
							</dl>
						</section>

						<div class="account-form-shell">
							<div class="card card--flat account-form-card">
								<h2 class="account-form-card__title">Смена пароля</h2>
								<p class="account-form-card__desc">Введите текущий пароль, затем новый — дважды, чтобы не ошибиться.</p>

								<form class="auth-card__form" method="post" action="<?= HOST ?>account/password" novalidate>
									<?= csrfField() ?>

									<div class="field">
										<label class="field__label" for="account-current-password">Текущий пароль</label>
										<div class="password-field">
											<input class="input password-field__input<?= isset($errors['current_password']) ? ' input--error' : '' ?>"
												id="account-current-password"
												type="password"
												name="current_password"
												autocomplete="current-password"
												required
												<?= isset($errors['current_password']) ? 'aria-invalid="true" aria-describedby="account-current-password-error"' : '' ?>>
											<button class="password-field__toggle"
												type="button"
												data-password-toggle="account-current-password"
												aria-controls="account-current-password"
												aria-pressed="false"
												aria-label="Показать пароль"
												hidden>
												<svg class="password-field__icon password-field__icon--show" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
													<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
													<circle cx="12" cy="12" r="3"></circle>
												</svg>
												<svg class="password-field__icon password-field__icon--hide" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
													<path d="M10.6 5.1A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a17.4 17.4 0 0 1-2.7 3.6M6.6 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7a9.7 9.7 0 0 0 5.4-1.6"></path>
													<path d="M9.9 9.9a3 3 0 0 0 4.2 4.2M3 3l18 18"></path>
												</svg>
											</button>
										</div>
										<?php if (isset($errors['current_password'])): ?>
											<span class="field__error" id="account-current-password-error" role="alert"><?= e($errors['current_password']) ?></span>
										<?php endif; ?>
									</div>

									<div class="field">
										<label class="field__label" for="account-new-password">Новый пароль</label>
										<div class="password-field">
											<input class="input password-field__input<?= isset($errors['password']) ? ' input--error' : '' ?>"
												id="account-new-password"
												type="password"
												name="password"
												autocomplete="new-password"
												required
												aria-describedby="<?= isset($errors['password']) ? 'account-new-password-error ' : '' ?>account-new-password-hint"
												<?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>>
											<button class="password-field__toggle"
												type="button"
												data-password-toggle="account-new-password"
												aria-controls="account-new-password"
												aria-pressed="false"
												aria-label="Показать пароль"
												hidden>
												<svg class="password-field__icon password-field__icon--show" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
													<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
													<circle cx="12" cy="12" r="3"></circle>
												</svg>
												<svg class="password-field__icon password-field__icon--hide" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
													<path d="M10.6 5.1A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a17.4 17.4 0 0 1-2.7 3.6M6.6 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7a9.7 9.7 0 0 0 5.4-1.6"></path>
													<path d="M9.9 9.9a3 3 0 0 0 4.2 4.2M3 3l18 18"></path>
												</svg>
											</button>
										</div>
										<span class="field__hint" id="account-new-password-hint">Не короче 4 символов</span>
										<?php if (isset($errors['password'])): ?>
											<span class="field__error" id="account-new-password-error" role="alert"><?= e($errors['password']) ?></span>
										<?php endif; ?>
									</div>

									<div class="field">
										<label class="field__label" for="account-password-confirm">Повторите пароль</label>
										<div class="password-field">
											<input class="input password-field__input<?= isset($errors['password_confirm']) ? ' input--error' : '' ?>"
												id="account-password-confirm"
												type="password"
												name="password_confirm"
												autocomplete="new-password"
												required
												<?= isset($errors['password_confirm']) ? 'aria-invalid="true" aria-describedby="account-password-confirm-error"' : '' ?>>
											<button class="password-field__toggle"
												type="button"
												data-password-toggle="account-password-confirm"
												aria-controls="account-password-confirm"
												aria-pressed="false"
												aria-label="Показать пароль"
												hidden>
												<svg class="password-field__icon password-field__icon--show" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
													<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
													<circle cx="12" cy="12" r="3"></circle>
												</svg>
												<svg class="password-field__icon password-field__icon--hide" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
													<path d="M10.6 5.1A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a17.4 17.4 0 0 1-2.7 3.6M6.6 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7a9.7 9.7 0 0 0 5.4-1.6"></path>
													<path d="M9.9 9.9a3 3 0 0 0 4.2 4.2M3 3l18 18"></path>
												</svg>
											</button>
										</div>
										<?php if (isset($errors['password_confirm'])): ?>
											<span class="field__error" id="account-password-confirm-error" role="alert"><?= e($errors['password_confirm']) ?></span>
										<?php endif; ?>
									</div>

									<div class="account-form-card__actions">
										<button class="btn btn--primary" type="submit">Сменить пароль</button>
									</div>
								</form>
							</div>
						</div>
					</div>
				</div>
			</section>
		</div>
	</main>

	<?php include ROOT . 'templates/partials/footer.tpl'; ?>
</body>

</html>
