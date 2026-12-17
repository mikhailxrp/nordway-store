<?php
$pageTitle       = 'Сравнение товаров — NORDWAY';
$pageDescription = 'Сравнение моделей туристического снаряжения NORDWAY по цене, весу, объёму, материалу, водозащите, сезонности и назначению.';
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
						<span class="breadcrumbs__current" aria-current="page">Сравнение товаров</span>
					</li>
				</ol>
			</nav>

			<section class="compare-page" aria-labelledby="compare-heading">
				<header class="compare-head">
					<div class="compare-head__info">
						<h1 class="compare-head__title" id="compare-heading">Сравнение товаров</h1>
						<?php if ($productsCount > 0): ?>
							<span class="compare-head__count">
								<?= (int)$productsCount ?> <?= e(pluralRu($productsCount, 'модель', 'модели', 'моделей')) ?> из <?= (int)$compareLimit ?>
							</span>
						<?php endif; ?>
					</div>

					<?php if ($productsCount > 0): ?>
						<div class="compare-head__controls">
							<label class="toggle compare-head__toggle">
								<input class="toggle__input" type="checkbox" data-compare-diff-toggle<?= $productsCount < 2 ? ' disabled' : '' ?>>
								<span>Показать только отличия</span>
							</label>

							<form class="compare-head__clear" method="post" action="<?= HOST ?>compare/clear">
								<?= csrfField() ?>
								<button class="btn btn--ghost btn--sm" type="submit">Очистить сравнение</button>
							</form>
						</div>
					<?php endif; ?>
				</header>

				<?php if ($productsCount === 0): ?>
					<div class="catalog-empty compare-empty">
						<h2 class="catalog-empty__title">В списке сравнения пока нет товаров</h2>
						<p class="catalog-empty__desc">Добавьте до <?= (int)$compareLimit ?> моделей из каталога, чтобы сравнить их по цене, весу, объёму, материалу, водозащите, сезонности и назначению.</p>
						<a class="btn btn--primary" href="<?= HOST ?>catalog">Перейти в каталог</a>
					</div>
				<?php else: ?>
					<?php if ($productsCount === 1): ?>
						<p class="compare-hint">Добавьте ещё хотя бы одну модель из каталога, чтобы увидеть подсветку отличий и сравнить характеристики бок о бок.</p>
					<?php endif; ?>

					<div class="compare-board">
						<?php if ($productsCount > 2): ?>
							<div class="compare-pair-picker" data-compare-pair-picker>
								<div class="compare-pair-picker__slot">
									<label class="sr-only" for="compare-slot-0">Первая модель для сравнения</label>
									<span class="select">
										<select class="input compare-pair-picker__select" id="compare-slot-0" data-compare-slot="0">
											<?php foreach ($products as $colIndex => $item): ?>
												<option value="<?= (int)$colIndex ?>"<?= $colIndex === 0 ? ' selected' : '' ?>><?= e($item['name']) ?></option>
											<?php endforeach; ?>
										</select>
									</span>
								</div>
								<div class="compare-pair-picker__slot">
									<label class="sr-only" for="compare-slot-1">Вторая модель для сравнения</label>
									<span class="select">
										<select class="input compare-pair-picker__select" id="compare-slot-1" data-compare-slot="1">
											<?php foreach ($products as $colIndex => $item): ?>
												<option value="<?= (int)$colIndex ?>"<?= $colIndex === 1 ? ' selected' : '' ?>><?= e($item['name']) ?></option>
											<?php endforeach; ?>
										</select>
									</span>
								</div>
							</div>
						<?php endif; ?>

						<div class="table-scroll">
							<table class="table comparison-table compare-table<?= $productsCount === 1 ? ' compare-table--single' : '' ?>" data-compare-table>
								<caption class="sr-only">Сравнение выбранных моделей снаряжения NORDWAY</caption>
								<thead>
									<tr>
										<th class="compare-table__label-col" scope="col">Параметр</th>
										<?php foreach ($products as $colIndex => $item): ?>
											<?php
											$itemUrl     = HOST . 'product/' . $item['slug'];
											$mobileClass = $colIndex === 0
												? ' is-mobile-slot-0'
												: ($colIndex === 1 ? ' is-mobile-slot-1' : ' is-mobile-hidden');
											?>
											<th class="compare-table__product-col<?= $mobileClass ?>" scope="col" data-compare-col="<?= (int)$colIndex ?>">
												<div class="compare-product">
													<div class="compare-product__media">
														<a class="compare-product__media-link" href="<?= e($itemUrl) ?>">
															<?php if ($item['cover'] !== null): ?>
																<?php
																$image         = $item['cover'];
																$imageAlt      = $item['name'];
																$imageClass    = 'compare-product__img';
																$imageSizes    = '(min-width: 900px) 240px, 210px';
																$imagePriority = true;
																include ROOT . 'templates/components/responsive-image.tpl';
																?>
															<?php else: ?>
																<div class="compare-product__placeholder" aria-hidden="true">
																	<svg class="icon icon--xl" viewBox="0 0 32 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
																		<path d="M2 21L11 5l6 9 4-6 9 13"></path>
																	</svg>
																</div>
															<?php endif; ?>
														</a>
														<form class="compare-product__remove-form" method="post" action="<?= HOST ?>compare/remove">
															<?= csrfField() ?>
															<input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
															<input type="hidden" name="return_to" value="/compare">
															<button class="compare-product__remove" type="submit" aria-label="Убрать из сравнения: <?= e($item['name']) ?>">
																<svg class="icon icon--sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
																	<path d="M18 6L6 18M6 6l12 12"></path>
																</svg>
															</button>
														</form>
													</div>

													<a class="compare-product__title" href="<?= e($itemUrl) ?>"><?= e($item['name']) ?></a>
													<span class="compare-product__sku"><?= e($item['sku']) ?></span>

													<div class="compare-product__action">
														<?php if ($item['has_variants']): ?>
															<a class="btn btn--dark btn--sm btn--full" href="<?= e($itemUrl) ?>">Выбрать</a>
														<?php else: ?>
															<form method="post" action="<?= HOST ?>cart/add">
																<?= csrfField() ?>
																<input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
																<input type="hidden" name="quantity" value="1">
																<input type="hidden" name="return_to" value="/compare">
																<button class="btn btn--primary btn--sm btn--full" type="submit">В корзину</button>
															</form>
														<?php endif; ?>
													</div>
												</div>
											</th>
										<?php endforeach; ?>
									</tr>
								</thead>
								<tbody>
									<?php foreach ($specRows as $row): ?>
										<tr data-compare-row data-compare-all-diff="<?= $row['is_diff'] ? '1' : '0' ?>">
											<th class="compare-table__row-label" scope="row"><?= e($row['label']) ?></th>
											<?php foreach ($row['values'] as $colIndex => $value): ?>
												<?php
												$cellClasses = [];
												if ($row['is_diff']) {
													$cellClasses[] = 'comparison-table__diff';
												}
												if ($row['tabular']) {
													$cellClasses[] = 'tabular-nums';
												}
												if ($colIndex === 0) {
													$cellClasses[] = 'is-mobile-slot-0';
												} elseif ($colIndex === 1) {
													$cellClasses[] = 'is-mobile-slot-1';
												} else {
													$cellClasses[] = 'is-mobile-hidden';
												}
												?>
												<td class="<?= e(implode(' ', $cellClasses)) ?>" data-compare-col="<?= (int)$colIndex ?>">
													<?php if ($row['strong']): ?>
														<strong class="compare-table__price"><?= e($value) ?></strong>
													<?php else: ?>
														<?= e($value) ?>
													<?php endif; ?>
												</td>
											<?php endforeach; ?>
										</tr>
									<?php endforeach; ?>
									<tr class="compare-table__no-diff" data-compare-no-diff hidden>
										<td colspan="<?= (int)($productsCount + 1) ?>">Все характеристики выбранных моделей совпадают.</td>
									</tr>
								</tbody>
							</table>
						</div>
					</div>

					<?php if ($productsCount < $compareLimit): ?>
						<div class="compare-footer">
							<a class="btn btn--secondary" href="<?= HOST ?>catalog">Добавить модель из каталога</a>
						</div>
					<?php endif; ?>
				<?php endif; ?>
			</section>
		</div>
	</main>

	<?php include ROOT . 'templates/partials/footer.tpl'; ?>
</body>

</html>
