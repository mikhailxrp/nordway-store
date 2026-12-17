<?php
/*
Карточка статьи журнала (.journal-card из prototypes/home.html).
Ожидает $card из prepareJournalCard(..., 'card') и необязательный
$cardHeadingTag ('h2' по умолчанию, на главной — 'h3').
Вся карточка кликабельна: ссылка заголовка растянута на карточку.
*/
$journalHeadingTag = ($cardHeadingTag ?? 'h2') === 'h3' ? 'h3' : 'h2';
?>
<article class="journal-card">
	<div class="journal-card__media">
		<?php if ($card['cover'] !== null): ?>
			<?php
			$image         = $card['cover'];
			$imageAlt      = '';
			$imageClass    = 'journal-card__img';
			$imageSizes    = '(min-width: 1181px) 400px, (min-width: 769px) 46vw, 92vw';
			$imagePriority = false;
			include ROOT . 'templates/components/responsive-image.tpl';
			?>
		<?php endif; ?>
		<?php if ($card['rubric_label'] !== ''): ?>
			<span class="badge <?= e($card['rubric_badge']) ?>"><?= e($card['rubric_label']) ?></span>
		<?php endif; ?>
	</div>
	<div class="journal-card__body">
		<<?= $journalHeadingTag ?> class="journal-card__title">
			<a class="journal-card__link" href="<?= e($card['url']) ?>"><?= e($card['title']) ?></a>
		</<?= $journalHeadingTag ?>>
		<?php if ((string)$card['excerpt'] !== ''): ?>
			<p class="journal-card__excerpt"><?= e($card['excerpt']) ?></p>
		<?php endif; ?>
		<div class="journal-card__meta">
			<span class="journal-card__meta-item">
				<svg class="icon icon--xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18"></path></svg>
				<time datetime="<?= e($card['date_iso']) ?>"><?= e($card['date_label']) ?></time>
			</span>
			<span class="journal-card__meta-item">
				<svg class="icon icon--xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>
				<span><?= (int)$card['read_minutes'] ?> мин чтения</span>
			</span>
		</div>
	</div>
</article>
