<?php
/*
Отзыв покупателя (.review-card). Ожидает $reviewCard из prepareReviewCard().
«Проверенная покупка» — у каждого: без выполненного заказа отзыв не оставить.
*/
?>
<article class="review-card">
	<div class="review-card__head">
		<div class="review-card__author">
			<span class="avatar avatar--sm" aria-hidden="true"><?= e($reviewCard['initials']) ?></span>
			<span class="review-card__name"><?= e($reviewCard['author']) ?></span>
			<span class="badge badge--success badge--sm">Проверенная покупка</span>
		</div>
		<time class="text-muted" datetime="<?= e($reviewCard['date_iso']) ?>"><?= e($reviewCard['date_label']) ?></time>
	</div>
	<div>
		<?php
		$ratingValue = $reviewCard['rating'];
		include ROOT . 'templates/components/rating-stars.tpl';
		?>
		<span class="sr-only">Оценка: <?= (int)$reviewCard['rating'] ?> из 5</span>
	</div>
	<p class="review-card__body"><?= nl2br(e($reviewCard['body'])) ?></p>
</article>
