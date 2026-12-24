<?php
/*
Секция «С этим товаром берут». Вызывается через renderTemplate(), а не include:
карточка переопределяет $product и другие переменные страницы.
Ожидает $relatedProducts из getRelatedProductCards(); пустой список — секции нет.
*/
if ($relatedProducts === []) {
	return;
}

$cardHeadingTag = 'h3';
$cardCompact    = true;
?>
<section class="store-section store-section--compact-top" aria-labelledby="related-products-heading">
	<div class="store-section__head">
		<h2 class="store-section__title" id="related-products-heading">С этим товаром берут</h2>
		<a class="store-section__link" href="<?= HOST ?>catalog">
			<span>Весь каталог</span>
			<svg class="store-section__link-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
				<path d="M5 12h14M13 6l6 6-6 6"></path>
			</svg>
		</a>
	</div>

	<div class="products-grid">
		<?php foreach ($relatedProducts as $product): ?>
			<?php include ROOT . 'templates/components/product-card.tpl'; ?>
		<?php endforeach; ?>
	</div>
</section>
