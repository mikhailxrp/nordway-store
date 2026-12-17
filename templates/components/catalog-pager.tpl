<?php
/*
Публичный пагинатор каталога (.catalog-pager / .pager).
Ожидает массив $pagination из buildCatalogPagination().
*/
if (empty($pagination['show'])) {
	return;
}
?>
<nav class="catalog-pager" aria-label="Страницы каталога">
	<div class="pager">
		<?php if ($pagination['prev_url'] !== null): ?>
			<a class="pager__btn pager__btn--prev" href="<?= e($pagination['prev_url']) ?>" data-catalog-link data-catalog-scroll="top">Назад</a>
		<?php else: ?>
			<span class="pager__btn pager__btn--prev" aria-disabled="true">Назад</span>
		<?php endif; ?>

		<?php foreach ($pagination['items'] as $item): ?>
			<?php if ($item['type'] === 'ellipsis'): ?>
				<span class="pager__ellipsis" aria-hidden="true">…</span>
			<?php elseif (!empty($item['current'])): ?>
				<span class="pager__btn" aria-current="page"><?= (int)$item['number'] ?></span>
			<?php else: ?>
				<a class="pager__btn" href="<?= e($item['url']) ?>" data-catalog-link data-catalog-scroll="top"><?= (int)$item['number'] ?></a>
			<?php endif; ?>
		<?php endforeach; ?>

		<?php if ($pagination['next_url'] !== null): ?>
			<a class="pager__btn pager__btn--next" href="<?= e($pagination['next_url']) ?>" data-catalog-link data-catalog-scroll="top">Вперёд</a>
		<?php else: ?>
			<span class="pager__btn pager__btn--next" aria-disabled="true">Вперёд</span>
		<?php endif; ?>
	</div>
</nav>
