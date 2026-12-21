<?php
$pageTitle       = 'Мои проекты — Личный кабинет NORDWAY';
$pageDescription = 'Сохранённые проекты путешествий и списки экипировки в личном кабинете NORDWAY.';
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
						<span class="breadcrumbs__current" aria-current="page">Мои проекты</span>
					</li>
				</ol>
			</nav>

			<section class="store-section store-section--compact-top account-page" aria-labelledby="account-trips-heading">
				<div class="account-layout">
					<?php include ROOT . 'templates/components/account-pass.tpl'; ?>

					<div class="account-main">
						<header class="account-main__head account-main__head--split">
							<div>
								<h1 class="account-main__title" id="account-trips-heading">Мои проекты</h1>
								<p class="account-main__lead">Сохранённые комплекты экипировки из планировщика. Можно вернуться к доработке или добавить недостающие позиции в корзину.</p>
							</div>
							<?php if (!empty($trips)): ?>
								<a class="btn btn--secondary btn--small account-trips-head-cta" href="<?= HOST ?>planner">Собрать новый комплект</a>
							<?php endif; ?>
						</header>

						<?php if (empty($trips)): ?>
							<div class="empty-state account-empty">
								<p class="empty-state__text">У вас пока нет сохранённых проектов. Соберите комплект в планировщике и сохраните его, чтобы вернуться к списку экипировки позже.</p>
								<div class="empty-state__action">
									<a class="btn btn--primary" href="<?= HOST ?>planner">Открыть планировщик</a>
								</div>
							</div>
						<?php else: ?>
							<div class="account-trips-list">
								<?php foreach ($trips as $trip): ?>
									<?php include ROOT . 'templates/components/saved-trip-card.tpl'; ?>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</section>
		</div>
	</main>

	<?php include ROOT . 'templates/partials/footer.tpl'; ?>
</body>

</html>
