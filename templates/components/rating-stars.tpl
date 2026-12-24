<?php
/*
Пять звёзд оценки (.rating-stars). Ожидает $ratingValue — от 0 до 5, дробная
округляется до целой звезды. Скрыты от скринридера: рядом обязателен текст.
*/
$filledStars = (int)round((float)$ratingValue);
?>
<span class="rating-stars" aria-hidden="true">
	<?php for ($star = 1; $star <= 5; $star++): ?>
		<svg class="icon icon--xs<?= $star > $filledStars ? ' rating-stars__empty' : '' ?>" viewBox="0 0 24 24" fill="currentColor" focusable="false"><path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21 7 14.2 2 9.3l6.9-1z"></path></svg>
	<?php endfor; ?>
</span>
