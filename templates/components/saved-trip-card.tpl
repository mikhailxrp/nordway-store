<?php
/*
Карточка сохранённого проекта путешествия (.saved-trip-card из prototypes/ui/app-components.html).
Ожидает массив $trip из getSavedTripCardsForUser().
*/
$availableCount = (int)$trip['available_count'];
$ownedCount     = (int)$trip['owned_count'];
?>
<article class="saved-trip-card">
	<div class="saved-trip-card__head">
		<div class="saved-trip-card__heading-group">
			<h2 class="saved-trip-card__title"><?= e($trip['title']) ?></h2>
			<p class="saved-trip-card__date">Обновлён <?= e($trip['updated_label']) ?></p>
		</div>
		<span class="badge badge--md <?= e($trip['badge_class']) ?>"><?= e($trip['badge_label']) ?></span>
	</div>

	<?php if ($trip['notes'] !== ''): ?>
		<p class="saved-trip-card__notes"><?= nl2br(e($trip['notes'])) ?></p>
	<?php endif; ?>

	<div class="saved-trip-card__chips">
		<?php foreach ($trip['chips'] as $chip): ?>
			<span class="chip"><?= e($chip) ?></span>
		<?php endforeach; ?>
	</div>

	<div class="saved-trip-card__stats">
		<div>
			<span class="saved-trip-card__stat-label">Позиций</span>
			<span class="saved-trip-card__stat-value">
				<?= $availableCount ?> шт.<?php if ($ownedCount > 0): ?> <span class="saved-trip-card__stat-sub">(<?= $ownedCount ?> есть)</span><?php endif; ?>
			</span>
		</div>
		<div>
			<span class="saved-trip-card__stat-label">Общий вес</span>
			<span class="saved-trip-card__stat-value"><?= $trip['has_weight'] ? e(formatWeightGrams((int)$trip['total_weight_g'])) : '—' ?></span>
		</div>
		<div>
			<span class="saved-trip-card__stat-label">К покупке</span>
			<span class="saved-trip-card__stat-value"><?= e(formatPrice((int)$trip['missing_total'])) ?></span>
		</div>
	</div>

	<div class="saved-trip-card__actions">
		<a class="btn btn--primary btn--small" href="<?= e($trip['planner_url']) ?>">Открыть в планировщике</a>

		<?php if (!empty($trip['missing_ids'])): ?>
			<form class="saved-trip-card__action-form" method="post" action="<?= HOST ?>cart/add-kit">
				<?= csrfField() ?>
				<input type="hidden" name="return_to" value="/account/trips">
				<?php foreach ($trip['missing_ids'] as $productId): ?>
					<input type="hidden" name="product_id[]" value="<?= (int)$productId ?>">
				<?php endforeach; ?>
				<button class="btn btn--secondary btn--small" type="submit">Недостающие в корзину</button>
			</form>
		<?php endif; ?>

		<form class="saved-trip-card__action-form saved-trip-card__action-form--delete"
			method="post"
			action="<?= HOST ?>account/trips/<?= (int)$trip['id'] ?>/delete"
			data-confirm="Удалить проект «<?= e($trip['title']) ?>»?">
			<?= csrfField() ?>
			<button class="btn btn--danger btn--small" type="submit">Удалить</button>
		</form>
	</div>
</article>
