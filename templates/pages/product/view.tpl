<?php
require_once ROOT . 'app/services/compare.php';
require_once ROOT . 'app/services/favorites.php';

$pageTitle       = $product['name'] . ' — NORDWAY';
$pageDescription = $product['short_description'] !== ''
	? (string)$product['short_description']
	: $product['name'] . ' в каталоге туристического снаряжения NORDWAY.';
$primaryImage    = $images[0] ?? null;
$isCompared      = isInCompare((int)$product['id']);
$isFavorite      = isInFavorites((int)$product['id']);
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
						<a class="breadcrumbs__link" href="<?= HOST ?>catalog">Каталог</a>
						<svg class="icon icon--xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
							<path d="M9 18l6-6-6-6"></path>
						</svg>
					</li>
					<li class="breadcrumbs__item">
						<a class="breadcrumbs__link" href="<?= HOST ?>catalog/<?= e($product['category_slug']) ?>"><?= e($product['category_name']) ?></a>
						<svg class="icon icon--xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
							<path d="M9 18l6-6-6-6"></path>
						</svg>
					</li>
					<li class="breadcrumbs__item">
						<span class="breadcrumbs__current" aria-current="page"><?= e($product['name']) ?></span>
					</li>
				</ol>
			</nav>

			<section class="product-hero" aria-label="Карточка товара">
				<div class="product-gallery product-gallery--photo">
					<?php if (!empty($images)): ?>
						<div class="product-gallery__thumbs" role="group" aria-label="Миниатюры фотографий товара">
							<?php foreach ($images as $index => $img): ?>
								<button class="product-gallery__thumb<?= $index === 0 ? ' is-active' : '' ?>"
									type="button"
									aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>"
									data-gallery-thumb
									data-src="<?= e($img['full']['src']) ?>"
									data-srcset="<?= e($img['full']['srcset']) ?>"
									data-alt="<?= e($img['alt']) ?>"
									aria-label="Фото <?= (int)($index + 1) ?>">
									<?php if ($img['thumb'] !== null): ?>
										<?php
										$image         = $img['thumb'];
										$imageAlt      = $img['alt'];
										$imageClass    = '';
										$imageSizes    = '72px';
										$imagePriority = $index === 0;
										include ROOT . 'templates/components/responsive-image.tpl';
										?>
									<?php endif; ?>
								</button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<div class="product-gallery__stage" data-gallery-stage>
						<?php if ($primaryImage !== null): ?>
							<img class="product-gallery__stage-img"
								src="<?= e($primaryImage['full']['src']) ?>"
								srcset="<?= e($primaryImage['full']['srcset']) ?>"
								sizes="(min-width: 1025px) 620px, 94vw"
								alt="<?= e($primaryImage['alt']) ?>"
								width="<?= (int)$primaryImage['full']['width'] ?>"
								height="<?= (int)$primaryImage['full']['height'] ?>"
								fetchpriority="high"
								decoding="async"
								data-gallery-stage-img>
							<button class="product-gallery__stage-action product-gallery__stage-action--zoom"
								type="button"
								data-modal-open="product-zoom-modal"
								aria-label="Увеличить фотографию товара">
								<svg class="icon icon--md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
									<circle cx="11" cy="11" r="7"></circle>
									<path d="M20 20l-3.5-3.5M11 8v6M8 11h6"></path>
								</svg>
							</button>
						<?php else: ?>
							<div>
								<svg class="icon icon--xl" viewBox="0 0 32 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
									<path d="M2 21L11 5l6 9 4-6 9 13"></path>
								</svg>
								<p class="product-gallery__stage-caption">Фотографии товара появятся позже</p>
							</div>
						<?php endif; ?>
						<form class="product-gallery__wish-form" method="post" action="<?= HOST ?>favorites/<?= $isFavorite ? 'remove' : 'add' ?>">
							<?= csrfField() ?>
							<input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
							<input type="hidden" name="return_to" value="/product/<?= e($product['slug']) ?>">
							<button class="product-gallery__stage-action product-gallery__stage-action--wish"
								type="submit"
								aria-pressed="<?= $isFavorite ? 'true' : 'false' ?>"
								aria-label="<?= e(($isFavorite ? 'Убрать из избранного: ' : 'В избранное: ') . $product['name']) ?>">
								<svg class="icon icon--md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
									<path d="M12 20.5s-7-4.5-9-8.5C1.5 9 3.5 5.5 7 5.5c2 0 3.7 1.1 5 2.8 1.3-1.7 3-2.8 5-2.8 3.5 0 5.5 3.5 4 6.5-2 4-9 8.5-9 8.5z"></path>
								</svg>
							</button>
						</form>
					</div>
				</div>

				<div class="product-buy-box product-buy-box--page">
					<div>
						<h1 class="product-buy-box__title"><?= e($product['name']) ?></h1>
						<div class="product-buy-box__meta">
							<?php if ($ratingSummary !== null): ?>
								<a class="product-card__rating product-buy-box__rating" href="#panel-reviews" data-tab-open="tab-reviews">
									<?php
									$ratingValue = $ratingSummary['average'];
									include ROOT . 'templates/components/rating-stars.tpl';
									?>
									<span><span class="sr-only">Рейтинг </span><?= e(formatRating($ratingSummary['average'])) ?> (<?= e(formatReviewsCount($ratingSummary['count'])) ?>)</span>
								</a>
							<?php endif; ?>
							<span class="data">Артикул: <span data-product-sku><?= e($displaySku) ?></span></span>
						</div>
					</div>

					<div class="product-buy-box__price-row">
						<span class="product-buy-box__price" data-product-price><?= e(formatPrice((int)$displayPrice)) ?></span>
						<?php $hasDiscount = $displayOld !== null && (int)$displayOld > (int)$displayPrice; ?>
						<span class="product-buy-box__old-price" data-product-old-price<?= !$hasDiscount ? ' hidden' : '' ?>><?= $hasDiscount ? e(formatPrice((int)$displayOld)) : '' ?></span>
						<span class="badge badge--sale" data-product-discount<?= $discountPercent <= 0 ? ' hidden' : '' ?>><?= $discountPercent > 0 ? '-' . (int)$discountPercent . '%' : '' ?></span>
					</div>

					<?php if ($product['short_description'] !== ''): ?>
						<p class="product-buy-box__lead"><?= nl2br(e($product['short_description'])) ?></p>
					<?php endif; ?>

					<?php if ($hasVariants && ($uniqueSizes !== [] || $uniqueColors !== [])): ?>
						<div class="product-buy-box__controls-grid">
							<?php if ($uniqueSizes !== []): ?>
								<div class="product-buy-box__variant-group">
									<span class="product-buy-box__variant-label"><?= e($sizeGroupLabel) ?></span>
									<div class="size-badges" role="group" aria-label="Выбор: <?= e($sizeGroupLabel) ?>">
										<?php foreach ($uniqueSizes as $sizeOption): ?>
											<?php $isSelectedSize = $sizeOption === $defaultSize; ?>
											<button class="size-badges__item<?= $isSelectedSize ? ' is-active' : '' ?>"
												type="button"
												aria-pressed="<?= $isSelectedSize ? 'true' : 'false' ?>"
												data-variant-size="<?= e($sizeOption) ?>">
												<?= e($sizeOption) ?>
											</button>
										<?php endforeach; ?>
									</div>
								</div>
							<?php endif; ?>

							<?php if ($uniqueColors !== []): ?>
								<div class="product-buy-box__variant-group">
									<span class="product-buy-box__variant-label">Цвет: <span class="product-buy-box__variant-value" data-product-color-name><?= e($defaultColor) ?></span></span>
									<div class="swatch-thumbs" role="group" aria-label="Выбор цвета">
										<?php foreach ($uniqueColors as $colorOption): ?>
											<?php
											$isSelectedColor  = $colorOption['name'] === $defaultColor;
											$isAvailableColor = isset($availableColorsForDefaultSize[$colorOption['name']]);
											$previewClass     = 'swatch-thumbs__preview swatch-thumbs__preview--custom'
												. (!empty($colorOption['is_light']) ? ' swatch-thumbs__preview--light' : '');
											?>
											<button class="swatch-thumbs__item<?= $isSelectedColor ? ' is-active' : '' ?>"
												type="button"
												aria-pressed="<?= $isSelectedColor ? 'true' : 'false' ?>"
												aria-disabled="<?= $isAvailableColor ? 'false' : 'true' ?>"
												data-variant-color="<?= e($colorOption['name']) ?>"
												aria-label="Цвет: <?= e($colorOption['name']) ?>">
												<span class="<?= e($previewClass) ?>"<?= $colorOption['hex'] !== '' ? ' style="--swatch-color: ' . e($colorOption['hex']) . '"' : '' ?>>
													<?= e($colorOption['name']) ?>
												</span>
											</button>
										<?php endforeach; ?>
									</div>
								</div>
							<?php endif; ?>
						</div>
						<script type="application/json" data-product-variants><?= $variantsJson ?></script>
					<?php endif; ?>

					<form class="product-buy-box__actions" method="post" action="<?= HOST ?>cart/add">
						<?= csrfField() ?>
						<input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
						<?php if ($defaultVariant !== null): ?>
							<input type="hidden" name="variant_id" value="<?= (int)$defaultVariant['id'] ?>" data-product-variant-id>
						<?php endif; ?>
						<input type="hidden" name="return_to" value="/product/<?= e($product['slug']) ?>">

						<div class="counter-input" data-counter>
							<button class="counter-input__btn" type="button" data-counter-dec aria-label="Уменьшить количество">−</button>
							<label class="sr-only" for="product-qty">Количество</label>
							<input class="counter-input__value" id="product-qty" name="quantity" type="number" min="1" max="10" value="1" data-counter-value>
							<button class="counter-input__btn" type="button" data-counter-inc aria-label="Увеличить количество">+</button>
						</div>

						<button class="btn btn--primary btn--lg btn--full" type="submit">
							<svg class="btn__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
								<circle cx="9" cy="20" r="1.5"></circle>
								<circle cx="17" cy="20" r="1.5"></circle>
								<path d="M3 4h2l2.4 11.2a1 1 0 0 0 1 .8h9.6a1 1 0 0 0 1-.8L21 8H7"></path>
							</svg>
							<span>В корзину</span>
						</button>
					</form>

					<div class="product-buy-box__secondary-row">
						<form method="post" action="<?= HOST ?>compare/<?= $isCompared ? 'remove' : 'add' ?>">
							<?= csrfField() ?>
							<input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
							<input type="hidden" name="return_to" value="/product/<?= e($product['slug']) ?>">
							<button class="btn btn--ghost btn--sm<?= $isCompared ? ' is-active' : '' ?>" type="submit" aria-pressed="<?= $isCompared ? 'true' : 'false' ?>">
								<svg class="btn__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
									<path d="M18 20V10M12 20V4M6 20v-6"></path>
								</svg>
								<span><?= $isCompared ? 'Убрать из сравнения' : 'Сравнить модель' ?></span>
							</button>
						</form>
						<?php if ($isCompared): ?>
							<a class="btn btn--link btn--sm" href="<?= HOST ?>compare">Перейти к сравнению</a>
						<?php endif; ?>
					</div>
				</div>
			</section>

			<?php if (!empty($specTiles)): ?>
				<section class="store-section store-section--compact-top" aria-label="Ключевые технические характеристики">
					<div class="spec-tiles">
						<?php foreach ($specTiles as $tile): ?>
							<div class="spec-tiles__item">
								<?php if ($tile['icon'] === 'volume'): ?>
									<svg class="spec-tiles__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true" focusable="false">
										<path d="M6 7h12v13H6zM9 7V5a3 3 0 0 1 6 0v2"></path>
									</svg>
								<?php elseif ($tile['icon'] === 'weight'): ?>
									<svg class="spec-tiles__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true" focusable="false">
										<path d="M20.2 3.8C15 3.8 8.4 7.5 5 14l5 5c6.5-3.4 10.2-10 10.2-15.2zM5 19l5-5"></path>
									</svg>
								<?php elseif ($tile['icon'] === 'material'): ?>
									<svg class="spec-tiles__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true" focusable="false">
										<path d="M4 8h16M4 16h16M8 4v16M16 4v16"></path>
									</svg>
								<?php elseif ($tile['icon'] === 'waterproof'): ?>
									<svg class="spec-tiles__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true" focusable="false">
										<path d="M12 2.7l5.6 6.4a7.5 7.5 0 1 1-11.2 0L12 2.7z"></path>
									</svg>
								<?php else: ?>
									<svg class="spec-tiles__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true" focusable="false">
										<path d="M3 20l7-12 4 6 3-4 4 10H3z"></path>
									</svg>
								<?php endif; ?>
								<span class="spec-tiles__label"><?= e($tile['label']) ?></span>
								<span class="spec-tiles__value"<?= $tile['data_attr'] !== '' ? ' ' . e($tile['data_attr']) : '' ?>><?= e($tile['value']) ?></span>
							</div>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>

			<section class="store-section store-section--compact-top" id="product-tabs" aria-labelledby="product-tabs-heading">
				<h2 class="sr-only" id="product-tabs-heading">Подробная информация о товаре</h2>
				<div class="tabs tabs--underline" data-tabs>
					<div class="tabs__list" role="tablist" aria-label="Разделы описания товара">
						<button class="tabs__tab" type="button" role="tab" id="tab-desc" aria-controls="panel-desc" aria-selected="<?= $showAllReviews ? 'false' : 'true' ?>"<?= $showAllReviews ? ' tabindex="-1"' : '' ?>>Описание</button>
						<button class="tabs__tab" type="button" role="tab" id="tab-specs" aria-controls="panel-specs" aria-selected="false" tabindex="-1">Характеристики</button>
						<button class="tabs__tab" type="button" role="tab" id="tab-reviews" aria-controls="panel-reviews" aria-selected="<?= $showAllReviews ? 'true' : 'false' ?>"<?= $showAllReviews ? '' : ' tabindex="-1"' ?>>Отзывы<?= $ratingSummary !== null ? ' (' . (int)$ratingSummary['count'] . ')' : '' ?></button>
					</div>

					<div class="tabs__panel<?= $showAllReviews ? '' : ' is-active' ?>" role="tabpanel" id="panel-desc" aria-labelledby="tab-desc"<?= $showAllReviews ? ' hidden' : '' ?>>
						<div class="product-details-grid">
							<div>
								<?php if (!empty($descriptionParagraphs)): ?>
									<?php foreach ($descriptionParagraphs as $paragraph): ?>
										<p><?= nl2br(e($paragraph)) ?></p>
									<?php endforeach; ?>
								<?php elseif ($product['short_description'] !== ''): ?>
									<p><?= nl2br(e($product['short_description'])) ?></p>
								<?php else: ?>
									<p>Подробное описание этого товара скоро появится.</p>
								<?php endif; ?>
							</div>

							<?php if ($ratingSummary !== null): ?>
								<div class="reviews-summary">
									<div class="reviews-summary__top">
										<div>
											<h3>Рейтинг и отзывы</h3>
											<div class="reviews-summary__score"><?= e(formatRating($ratingSummary['average'])) ?> из 5</div>
											<div class="product-card__rating">
												<?php
												$ratingValue = $ratingSummary['average'];
												include ROOT . 'templates/components/rating-stars.tpl';
												?>
												<span><?= e(formatReviewsCount($ratingSummary['count'])) ?></span>
											</div>
										</div>

										<ul class="reviews-summary__bars" aria-label="Распределение оценок">
											<?php foreach ($ratingSummary['bars'] as $bar): ?>
												<li class="reviews-summary__bar-row">
													<span class="product-card__rating"><span class="sr-only">Оценка </span><?= (int)$bar['rating'] ?> <svg class="icon icon--xs" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21 7 14.2 2 9.3l6.9-1z"></path></svg></span>
													<div class="reviews-summary__bar-track"><div class="reviews-summary__bar-fill" style="--bar-value: <?= (int)$bar['percent'] ?>%"></div></div>
													<span><?= (int)$bar['percent'] ?>%</span>
												</li>
											<?php endforeach; ?>
										</ul>
									</div>

									<?php
									$reviewCard = $reviewCards[0];
									include ROOT . 'templates/components/review-card.tpl';
									?>
									<a class="reviews-summary__link" href="#panel-reviews" data-tab-open="tab-reviews">Читать отзывы</a>
								</div>
							<?php endif; ?>
						</div>
					</div>

					<div class="tabs__panel" role="tabpanel" id="panel-specs" aria-labelledby="tab-specs" hidden>
						<dl class="product-specs-dl">
							<?php foreach ($specRows as $row): ?>
								<div class="product-specs-dl__row">
									<dt class="product-specs-dl__term"><?= e($row['term']) ?></dt>
									<dd class="product-specs-dl__value"<?= $row['data_attr'] !== '' ? ' ' . e($row['data_attr']) : '' ?>><?= e($row['value']) ?></dd>
								</div>
							<?php endforeach; ?>
						</dl>
					</div>

					<div class="tabs__panel<?= $showAllReviews ? ' is-active' : '' ?>" role="tabpanel" id="panel-reviews" aria-labelledby="tab-reviews"<?= $showAllReviews ? '' : ' hidden' ?>>
						<div class="product-reviews">
							<div class="product-reviews__intro">
								<?php if ($ratingSummary === null): ?>
									<p class="product-reviews__empty">У этого товара пока нет отзывов.</p>
								<?php endif; ?>
								<?php if ($canReview): ?>
									<div class="product-reviews__own">
										<a class="btn btn--secondary" href="<?= HOST ?>account/reviews/<?= (int)$product['id'] ?>"><?= $ownReviewStatus !== null ? 'Мой отзыв' : 'Оставить отзыв' ?></a>
										<?php if ($ownReviewStatus !== null): ?>
											<span class="badge <?= e($ownReviewStatus['badge']) ?>"><?= e($ownReviewStatus['label']) ?></span>
										<?php endif; ?>
									</div>
								<?php else: ?>
									<p class="product-reviews__note">Отзыв может оставить покупатель, который заказал этот товар в своём аккаунте и уже получил его.</p>
								<?php endif; ?>
							</div>

							<?php if ($reviewCards !== []): ?>
								<div class="product-reviews-list">
									<?php foreach ($reviewCards as $reviewCard): ?>
										<?php include ROOT . 'templates/components/review-card.tpl'; ?>
									<?php endforeach; ?>
								</div>

								<?php if ($ratingSummary['count'] > count($reviewCards)): ?>
									<a class="btn btn--secondary product-reviews__more" href="<?= HOST ?>product/<?= e($product['slug']) ?>?reviews=all#product-tabs">Показать все отзывы</a>
								<?php endif; ?>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</section>

			<?php renderTemplate('components/related-products.tpl', ['relatedProducts' => $relatedProducts]); ?>
		</div>
	</main>

	<?php include ROOT . 'templates/partials/footer.tpl'; ?>

	<?php if ($primaryImage !== null): ?>
		<div class="modal-backdrop" id="product-zoom-modal" hidden>
			<div class="modal modal--lg" role="dialog" aria-modal="true" aria-labelledby="zoom-modal-title">
				<div class="modal__header">
					<h2 class="modal__title" id="zoom-modal-title"><?= e($product['name']) ?></h2>
					<button class="modal__close" type="button" data-modal-close aria-label="Закрыть просмотр фото">
						<svg class="icon icon--md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
							<path d="M18 6L6 18M6 6l12 12"></path>
						</svg>
					</button>
				</div>
				<div class="modal__body">
					<img class="product-zoom-img"
						src="<?= e($primaryImage['full']['src']) ?>"
						alt="<?= e($primaryImage['alt']) ?>"
						width="<?= (int)$primaryImage['full']['width'] ?>"
						height="<?= (int)$primaryImage['full']['height'] ?>"
						data-gallery-zoom-img>
				</div>
			</div>
		</div>
	<?php endif; ?>
</body>

</html>
