<?php
$pageTitle       = 'Новый пароль — NORDWAY';
$pageDescription = 'Установка нового пароля для входа в аккаунт NORDWAY.';
$flashSuccess    = getFlash('success');
$flashError      = getFlash('error');
?>
<!DOCTYPE html>
<html lang="ru">

<head>
	<?php include ROOT . 'templates/partials/head.tpl'; ?>
</head>

<body>
	<main class="admin-auth-page">
		<section class="admin-auth-visual" aria-label="О магазине NORDWAY">
			<img class="admin-auth-visual__img" src="<?= asset('assets/img/home/hero-camp.webp') ?>" alt="Вечерний палаточный лагерь в горах" width="960" height="1080" loading="eager">
			<div class="admin-auth-visual__content">
				<a class="brand-logo brand-logo--inverse" href="<?= HOST ?>">
					<svg class="icon icon--lg" viewBox="0 0 32 24" fill="none" aria-hidden="true" focusable="false">
						<path d="M2 21L11 5l6 9 4-6 9 13" stroke="#F5F3EE" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"></path>
						<path d="M8.5 9.5L11 5l3 4.5" stroke="#D87936" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"></path>
					</svg>
					<span>NORDWAY</span>
				</a>
			</div>

			<div class="admin-auth-visual__content">
				<p class="admin-auth-visual__title">Снаряжение, с которым путь начинается уверенно</p>
				<p class="admin-auth-visual__desc">Единый вход в аккаунт NORDWAY — отслеживайте заказы, управляйте профилем и переходите к нужным разделам без лишних шагов.</p>
			</div>
		</section>

		<section class="admin-auth-main" aria-labelledby="reset-heading">
			<div class="admin-auth-box">
				<div class="admin-auth-box__top">
					<a class="brand-logo" href="<?= HOST ?>">
						<svg class="icon icon--lg" viewBox="0 0 32 24" fill="none" aria-hidden="true" focusable="false">
							<path d="M2 21L11 5l6 9 4-6 9 13" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"></path>
							<path d="M8.5 9.5L11 5l3 4.5" stroke="#D87936" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"></path>
						</svg>
						<span>NORDWAY</span>
					</a>
					<button class="store-header__icon-action" type="button" data-theme-toggle aria-label="Переключить светлую и тёмную тему">
						<svg class="theme-toggle__icon theme-toggle__icon--moon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
							<path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5Z"></path>
						</svg>
						<svg class="theme-toggle__icon theme-toggle__icon--sun" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
							<circle cx="12" cy="12" r="4"></circle>
							<path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"></path>
						</svg>
					</button>
				</div>

				<?php
				$flashItems = ['success' => $flashSuccess, 'error' => $flashError];
				include ROOT . 'templates/components/flash-stack.tpl';
				?>

				<div class="auth-card">
					<?php if (!$isValidLink): ?>
						<header class="auth-card__head">
							<h1 class="auth-card__title" id="reset-heading">Ссылка не работает</h1>
							<p class="auth-card__subtitle">Она устарела, уже была использована или скопирована не целиком. Запросите новую — старые ссылки после этого перестают действовать.</p>
						</header>
						<div class="auth-card__actions">
							<a class="btn btn--primary" href="<?= HOST ?>forgot-password">Запросить новую ссылку</a>
							<a class="auth-card__link" href="<?= HOST ?>login">Ко входу</a>
						</div>
					<?php else: ?>
						<header class="auth-card__head">
							<h1 class="auth-card__title" id="reset-heading">Новый пароль</h1>
							<p class="auth-card__subtitle">Задайте новый пароль — после сохранения вы сразу войдёте в аккаунт.</p>
						</header>

						<form class="auth-card__form" method="post" action="<?= HOST ?>reset-password/<?= e($resetToken) ?>" novalidate>
							<?= csrfField() ?>

							<div class="field">
								<label class="field__label" for="reset-password">Новый пароль</label>
								<div class="password-field">
									<input class="input password-field__input<?= isset($errors['password']) ? ' input--error' : '' ?>"
										id="reset-password"
										type="password"
										name="password"
										autocomplete="new-password"
										required
										autofocus
										aria-describedby="<?= isset($errors['password']) ? 'reset-password-error ' : '' ?>reset-password-hint"
										<?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>>
									<button class="password-field__toggle"
										type="button"
										data-password-toggle="reset-password"
										aria-controls="reset-password"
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
								<span class="field__hint" id="reset-password-hint">Не короче 4 символов</span>
								<?php if (isset($errors['password'])): ?>
									<span class="field__error" id="reset-password-error" role="alert"><?= e($errors['password']) ?></span>
								<?php endif; ?>
							</div>

							<div class="field">
								<label class="field__label" for="reset-password-confirm">Повторите пароль</label>
								<div class="password-field">
									<input class="input password-field__input<?= isset($errors['password_confirm']) ? ' input--error' : '' ?>"
										id="reset-password-confirm"
										type="password"
										name="password_confirm"
										autocomplete="new-password"
										required
										<?= isset($errors['password_confirm']) ? 'aria-invalid="true" aria-describedby="reset-password-confirm-error"' : '' ?>>
									<button class="password-field__toggle"
										type="button"
										data-password-toggle="reset-password-confirm"
										aria-controls="reset-password-confirm"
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
									<span class="field__error" id="reset-password-confirm-error" role="alert"><?= e($errors['password_confirm']) ?></span>
								<?php endif; ?>
							</div>

							<button class="btn btn--primary btn--lg btn--full" type="submit">Сохранить пароль</button>
						</form>
					<?php endif; ?>
				</div>

				<div class="auth-card__bottom">
					<a class="auth-card__back-link" href="<?= HOST ?>">Вернуться на витрину магазина</a>
				</div>
			</div>
		</section>
	</main>

	<script type="module" src="<?= asset('assets/js/main.js') ?>"></script>
</body>

</html>
