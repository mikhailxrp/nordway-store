<?php
$isNew           = $review === null;
$pageHeading     = $isNew ? 'Новый отзыв' : 'Мой отзыв';
$pageTitle       = $pageHeading . ' — ' . $product['name'] . ' — NORDWAY';
$pageDescription = 'Отзыв покупателя о товаре ' . $product['name'] . ' в магазине NORDWAY.';
$productUrl      = HOST . 'product/' . $product['slug'];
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
						<span class="breadcrumbs__current" aria-current="page"><?= e($pageHeading) ?></span>
					</li>
				</ol>
			</nav>

			<section class="store-section store-section--compact-top account-page" aria-labelledby="account-review-heading">
				<div class="account-layout">
					<?php include ROOT . 'templates/components/account-pass.tpl'; ?>

					<div class="account-main">
						<header class="account-main__head">
							<h1 class="account-main__title" id="account-review-heading"><?= e($pageHeading) ?></h1>
							<?php if ($isNew): ?>
								<p class="account-main__lead">Расскажите, как вещь показала себя в деле: где были, что понравилось, чего не хватило.</p>
							<?php endif; ?>
						</header>

						<section class="card card--flat account-panel" aria-label="Отзыв о товаре <?= e($product['name']) ?>">
							<div class="account-review-product">
								<div class="cart-item__thumb account-review-product__thumb">
									<?php if ($cover !== null): ?>
										<?php
										$image         = $cover;
										$imageAlt      = '';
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
								<div class="account-review-product__info">
									<h2 class="cart-item__title">
										<?php if (!empty($product['is_published'])): ?>
											<a class="cart-item__title-link" href="<?= e($productUrl) ?>"><?= e($product['name']) ?></a>
										<?php else: ?>
											<?= e($product['name']) ?>
										<?php endif; ?>
									</h2>
									<?php if ($statusInfo !== null): ?>
										<span class="badge <?= e($statusInfo['badge']) ?>"><?= e($statusInfo['label']) ?></span>
									<?php endif; ?>
								</div>
							</div>

							<?php if (!$isNew): ?>
								<p class="account-review-note">
									<?php if ($review['status'] === 'approved'): ?>
										Отзыв виден всем посетителям. Если его изменить, он исчезнет с сайта до новой проверки.
									<?php elseif ($review['status'] === 'rejected'): ?>
										Отзыв не прошёл проверку. Исправьте его и отправьте ещё раз.
									<?php else: ?>
										Мы проверяем отзыв. После проверки он появится на странице товара.
									<?php endif; ?>
								</p>
							<?php endif; ?>

							<form class="account-profile-form" id="review-form" method="post" action="<?= HOST ?>account/reviews/<?= (int)$product['id'] ?>" novalidate>
								<?= csrfField() ?>

								<fieldset class="rating-input"<?= isset($errors['rating']) ? ' aria-describedby="review-rating-error"' : '' ?>>
									<legend class="field__label rating-input__legend">Ваша оценка</legend>
									<div class="rating-input__stars">
										<?php foreach ($ratings as $value => $label): ?>
											<label class="rating-input__item">
												<input class="rating-input__control" type="radio" name="rating" value="<?= (int)$value ?>" required<?= $input['rating'] === $value ? ' checked' : '' ?>>
												<svg class="rating-input__star" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21 7 14.2 2 9.3l6.9-1z"></path></svg>
												<span class="rating-input__caption"><?= (int)$value ?> — <?= e(mb_strtolower($label)) ?></span>
											</label>
										<?php endforeach; ?>
									</div>
									<?php if (isset($errors['rating'])): ?>
										<span class="field__error" id="review-rating-error" role="alert"><?= e($errors['rating']) ?></span>
									<?php endif; ?>
								</fieldset>

								<div class="field">
									<label class="field__label" for="review-body">Отзыв</label>
									<textarea class="input account-review-body<?= isset($errors['body']) ? ' input--error' : '' ?>"
										id="review-body"
										name="body"
										rows="7"
										maxlength="<?= (int)REVIEW_BODY_MAX ?>"
										required
										aria-describedby="<?= isset($errors['body']) ? 'review-body-error ' : '' ?>review-body-hint"
										<?= isset($errors['body']) ? 'aria-invalid="true"' : '' ?>><?= e($input['body']) ?></textarea>
									<span class="field__hint" id="review-body-hint">От <?= (int)REVIEW_BODY_MIN ?> до <?= (int)REVIEW_BODY_MAX ?> символов</span>
									<?php if (isset($errors['body'])): ?>
										<span class="field__error" id="review-body-error" role="alert"><?= e($errors['body']) ?></span>
									<?php endif; ?>
								</div>

								<div class="field">
									<label class="field__label" for="review-author">Имя для подписи</label>
									<input class="input<?= isset($errors['author_name']) ? ' input--error' : '' ?>"
										id="review-author"
										type="text"
										name="author_name"
										value="<?= e($input['author_name']) ?>"
										maxlength="<?= (int)REVIEW_AUTHOR_MAX ?>"
										autocomplete="name"
										required
										aria-describedby="<?= isset($errors['author_name']) ? 'review-author-error ' : '' ?>review-author-hint"
										<?= isset($errors['author_name']) ? 'aria-invalid="true"' : '' ?>>
									<span class="field__hint" id="review-author-hint">Его увидят все посетители магазина</span>
									<?php if (isset($errors['author_name'])): ?>
										<span class="field__error" id="review-author-error" role="alert"><?= e($errors['author_name']) ?></span>
									<?php endif; ?>
								</div>
							</form>

							<div class="account-review-actions">
								<button class="btn btn--primary" type="submit" form="review-form"><?= $isNew ? 'Отправить отзыв' : 'Сохранить и отправить на проверку' ?></button>
								<?php if (!$isNew): ?>
									<form class="account-review-actions__delete" method="post"
										action="<?= HOST ?>account/reviews/<?= (int)$product['id'] ?>/delete"
										data-confirm="Удалить отзыв? Восстановить его будет нельзя.">
										<?= csrfField() ?>
										<button class="btn btn--danger" type="submit">Удалить отзыв</button>
									</form>
								<?php endif; ?>
							</div>
						</section>
					</div>
				</div>
			</section>
		</div>
	</main>

	<?php include ROOT . 'templates/partials/footer.tpl'; ?>
</body>

</html>
