<?php
/*
Карточка товара в сетке каталога (.product-card).
Ожидает массив $product с подготовленным $product['cover'] (из getImageVariant(..., 'card')),
$product['discount_percent'], $product['meta_line'] и $product['rating']
(из attachProductRatings(); null — отзывов нет, строка рейтинга не выводится).
$cardCompact = true — компактная карточка: без бейджей, избранного, сравнения, строки
характеристик и старой цены; discount_percent и meta_line для неё не нужны.
*/
require_once ROOT . 'app/services/compare.php';
require_once ROOT . 'app/services/favorites.php';

$productUrl     = HOST . 'product/' . $product['slug'];
$requestUri     = (string)($_SERVER['REQUEST_URI'] ?? '/catalog');
$returnPath     = (string)(parse_url($requestUri, PHP_URL_PATH) ?: '/catalog');
$returnQuery    = (string)(parse_url($requestUri, PHP_URL_QUERY) ?? '');
$returnTo       = $returnQuery !== '' ? $returnPath . '?' . $returnQuery : $returnPath;
$isHit          = !empty($product['is_featured']);
$isCompared     = isInCompare((int)$product['id']);
$isFavorite     = isInFavorites((int)$product['id']);
$isCompact      = !empty($cardCompact);
$headingTagName = ($cardHeadingTag ?? 'h2') === 'h3' ? 'h3' : 'h2';
?>
<article class="product-card<?= $isCompact ? ' product-card--compact' : '' ?>">
	<div class="product-card__media">
		<a href="<?= e($productUrl) ?>">
			<?php if ($product['cover'] !== null): ?>
				<?php
				$image         = $product['cover'];
				$imageAlt      = $product['name'];
				$imageClass    = 'product-card__img';
				$imageSizes    = '(min-width: 1181px) 300px, (min-width: 540px) 46vw, 92vw';
				$imagePriority = !empty($cardPriority);
				include ROOT . 'templates/components/responsive-image.tpl';
				?>
			<?php else: ?>
				<div class="product-card__visual" aria-hidden="true">
					<svg class="icon icon--xl" viewBox="0 0 32 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
						<path d="M2 21L11 5l6 9 4-6 9 13"></path>
					</svg>
				</div>
			<?php endif; ?>
		</a>
		<?php if (!$isCompact && ($isHit || $product['discount_percent'] > 0)): ?>
			<div class="product-card__badges">
				<?php if ($isHit): ?>
					<span class="badge badge--hit">Хит</span>
				<?php endif; ?>
				<?php if ($product['discount_percent'] > 0): ?>
					<span class="badge badge--sale">-<?= (int)$product['discount_percent'] ?>%</span>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<?php if (!$isCompact): ?>
			<div class="product-card__tools">
				<form class="product-card__tool-form" method="post" action="<?= HOST ?>favorites/<?= $isFavorite ? 'remove' : 'add' ?>">
					<?= csrfField() ?>
					<input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
					<input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
					<button class="product-card__icon-btn product-card__icon-btn--wish<?= $isFavorite ? ' is-active' : '' ?>"
						type="submit"
						aria-pressed="<?= $isFavorite ? 'true' : 'false' ?>"
						aria-label="<?= e(($isFavorite ? 'Убрать из избранного: ' : 'В избранное: ') . $product['name']) ?>">
						<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
							<path d="M12 20.5s-7-4.5-9-8.5C1.5 9 3.5 5.5 7 5.5c2 0 3.7 1.1 5 2.8 1.3-1.7 3-2.8 5-2.8 3.5 0 5.5 3.5 4 6.5-2 4-9 8.5-9 8.5z"></path>
						</svg>
					</button>
				</form>
				<form class="product-card__tool-form" method="post" action="<?= HOST ?>compare/<?= $isCompared ? 'remove' : 'add' ?>">
					<?= csrfField() ?>
					<input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
					<input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
					<button class="product-card__icon-btn<?= $isCompared ? ' is-active' : '' ?>"
						type="submit"
						aria-pressed="<?= $isCompared ? 'true' : 'false' ?>"
						aria-label="<?= e(($isCompared ? 'Убрать из сравнения: ' : 'Сравнить: ') . $product['name']) ?>">
						<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
							<path d="M18 20V10M12 20V4M6 20v-6"></path>
						</svg>
					</button>
				</form>
			</div>
		<?php endif; ?>
	</div>

	<div class="product-card__body">
		<?php if (!empty($product['rating'])): ?>
			<div class="product-card__rating">
				<span class="rating-stars" aria-hidden="true"><svg class="icon icon--xs" viewBox="0 0 24 24" fill="currentColor" focusable="false"><path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21 7 14.2 2 9.3l6.9-1z"></path></svg></span>
				<span aria-hidden="true"><?= e(formatRating($product['rating']['average'])) ?> (<?= (int)$product['rating']['count'] ?>)</span>
				<span class="sr-only">Рейтинг <?= e(formatRating($product['rating']['average'])) ?> из 5, <?= e(formatReviewsCount($product['rating']['count'])) ?></span>
			</div>
		<?php endif; ?>
		<<?= $headingTagName ?> class="product-card__title">
			<a class="product-card__title-link" href="<?= e($productUrl) ?>"><?= e($product['name']) ?></a>
		</<?= $headingTagName ?>>
		<?php if (!$isCompact && $product['meta_line'] !== ''): ?>
			<span class="product-card__meta"><?= e($product['meta_line']) ?></span>
		<?php endif; ?>
	</div>

	<div class="product-card__footer">
		<?php $hasVariants = !empty($product['has_variants']); ?>
		<div class="product-card__prices">
			<span class="product-card__price"><?= $hasVariants ? 'от ' : '' ?><?= e(formatPrice((int)$product['price'])) ?></span>
			<?php if (!$isCompact && $product['old_price'] !== null && (int)$product['old_price'] > (int)$product['price']): ?>
				<span class="product-card__old-price"><?= e(formatPrice((int)$product['old_price'])) ?></span>
			<?php endif; ?>
		</div>
		<?php if ($hasVariants): ?>
			<a class="btn btn--dark<?= $isCompact ? '' : ' btn--full' ?>" href="<?= e($productUrl) ?>"<?= $isCompact ? ' aria-label="' . e('Выбрать вариант: ' . $product['name']) . '"' : '' ?>>Выбрать</a>
		<?php else: ?>
			<form method="post" action="<?= HOST ?>cart/add">
				<?= csrfField() ?>
				<input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
				<input type="hidden" name="quantity" value="1">
				<input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
				<?php if ($isCompact): ?>
					<button class="btn btn--dark btn--icon" type="submit" aria-label="<?= e('В корзину: ' . $product['name']) ?>">
						<svg class="btn__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
							<circle cx="9" cy="20" r="1.5"></circle>
							<circle cx="17" cy="20" r="1.5"></circle>
							<path d="M3 4h2l2.4 11.2a1 1 0 0 0 1 .8h9.6a1 1 0 0 0 1-.8L21 8H7"></path>
						</svg>
					</button>
				<?php else: ?>
					<button class="btn btn--dark btn--full" type="submit">В корзину</button>
				<?php endif; ?>
			</form>
		<?php endif; ?>
	</div>
</article>
