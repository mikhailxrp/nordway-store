<?php
$isCategory      = $activeCategory !== null;
$heading         = $catalogHeading;
$subtitle        = $catalogSubtitle;
$pageTitle       = $catalogPageTitle;
$pageDescription = $subtitle;
$priceSlider     = $sliders['price'] ?? null;
$weightSlider    = $sliders['weight'] ?? null;
$volumeSlider    = $sliders['volume'] ?? null;
?>
<!DOCTYPE html>
<html lang="ru">

<head>
	<?php include ROOT . 'templates/partials/head.tpl'; ?>
	<?php if ($canonicalUrl !== null): ?>
		<link rel="canonical" href="<?= e($canonicalUrl) ?>">
	<?php endif; ?>
</head>

<body>
	<?php include ROOT . 'templates/partials/header.tpl'; ?>

	<main class="page" data-catalog>
		<div class="container">
			<nav class="page-breadcrumbs" aria-label="Хлебные крошки" data-catalog-breadcrumbs>
				<ol class="breadcrumbs__list">
					<li class="breadcrumbs__item">
						<a class="breadcrumbs__link" href="<?= HOST ?>">Главная</a>
						<svg class="icon icon--xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
							<path d="M9 18l6-6-6-6"></path>
						</svg>
					</li>
					<?php if ($isCategory): ?>
						<li class="breadcrumbs__item">
							<a class="breadcrumbs__link" href="<?= HOST ?>catalog" data-catalog-link>Каталог</a>
							<svg class="icon icon--xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
								<path d="M9 18l6-6-6-6"></path>
							</svg>
						</li>
						<li class="breadcrumbs__item">
							<span class="breadcrumbs__current" aria-current="page"><?= e($activeCategory['name']) ?></span>
						</li>
					<?php else: ?>
						<li class="breadcrumbs__item">
							<span class="breadcrumbs__current" aria-current="page">Каталог снаряжения</span>
						</li>
					<?php endif; ?>
				</ol>
			</nav>

			<header class="catalog-hero" data-catalog-hero>
				<div>
					<h1 class="catalog-hero__title"><?= e($heading) ?></h1>
					<p class="catalog-hero__subtitle"><?= e($subtitle) ?></p>
				</div>
				<span class="catalog-hero__count" data-catalog-count aria-live="polite">
					<?= e($countText) ?>
				</span>
			</header>

			<div class="catalog-layout">
				<div class="catalog-sidebar__backdrop" data-filters-backdrop hidden></div>

				<aside class="catalog-sidebar" id="catalog-filters-panel" data-filters-sidebar aria-label="Фильтры каталога">
					<form class="catalog-filters" id="catalog-filters-form" method="get" action="<?= e($resetUrl) ?>" data-catalog-form>
						<input type="hidden" name="q" value="<?= e($searchQuery) ?>" data-filter-search<?= $searchQuery === '' ? ' disabled' : '' ?>>
						<div class="catalog-sidebar__mobile-head">
							<h2 class="catalog-filters__heading">Фильтры</h2>
							<button class="store-header__icon-action" type="button" data-filters-close aria-label="Закрыть панель фильтров">
								<svg class="icon icon--md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
									<path d="M18 6L6 18M6 6l12 12"></path>
								</svg>
							</button>
						</div>

						<div class="catalog-filters__group" data-catalog-categories>
							<h2 class="catalog-filters__heading">Категория</h2>
							<ul class="catalog-sidebar__cats">
								<li>
									<a class="catalog-sidebar__cat-btn" href="<?= e($allCategoriesUrl) ?>" data-catalog-link data-catalog-category-link<?= !$isCategory ? ' aria-current="page"' : '' ?>>
										<span>Все категории</span>
										<span class="catalog-sidebar__cat-count"><?= (int)$totalPublishedCount ?></span>
									</a>
								</li>
								<?php foreach ($categories as $category): ?>
									<?php $isCurrent = $isCategory && (int)$activeCategory['id'] === (int)$category['id']; ?>
									<li>
										<a class="catalog-sidebar__cat-btn" href="<?= e($category['url']) ?>" data-catalog-link data-catalog-category-link<?= $isCurrent ? ' aria-current="page"' : '' ?>>
											<span><?= e($category['name']) ?></span>
											<span class="catalog-sidebar__cat-count"><?= (int)$category['published_count'] ?></span>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>

						<div class="catalog-filters__group" data-catalog-price-group<?= $priceSlider === null ? ' hidden' : '' ?>>
							<?php if ($priceSlider !== null): ?>
								<div class="range-field">
									<div class="range-field__head">
										<label class="catalog-filters__heading" for="filter-price">Цена до</label>
										<span class="range-field__value" id="filter-price-output"><?= e(formatPrice((int)$priceSlider['value'])) ?></span>
									</div>
									<input class="range-slider"
										id="filter-price"
										type="range"
										name="price_max"
										min="<?= (int)$priceSlider['min'] ?>"
										max="<?= (int)$priceSlider['max'] ?>"
										step="<?= (int)$priceSlider['step'] ?>"
										value="<?= (int)$priceSlider['value'] ?>"
										data-filter-price
										data-range-output="filter-price-output"
										data-range-unit="₽">
								</div>
							<?php endif; ?>
						</div>

						<div class="catalog-filters__group" data-catalog-weight-group<?= $weightSlider === null ? ' hidden' : '' ?>>
							<?php if ($weightSlider !== null): ?>
								<div class="range-field">
									<div class="range-field__head">
										<label class="catalog-filters__heading" for="filter-weight">Вес до</label>
										<span class="range-field__value" id="filter-weight-output"><?= e(number_format((int)$weightSlider['value'], 0, '', ' ')) ?> г</span>
									</div>
									<input class="range-slider"
										id="filter-weight"
										type="range"
										name="weight_max"
										min="<?= (int)$weightSlider['min'] ?>"
										max="<?= (int)$weightSlider['max'] ?>"
										step="<?= (int)$weightSlider['step'] ?>"
										value="<?= (int)$weightSlider['value'] ?>"
										data-filter-weight
										data-range-output="filter-weight-output"
										data-range-unit="г">
								</div>
							<?php endif; ?>
						</div>

						<div class="catalog-filters__group" data-catalog-volume-group<?= $volumeSlider === null ? ' hidden' : '' ?>>
							<?php if ($volumeSlider !== null): ?>
								<div class="range-field">
									<div class="range-field__head">
										<label class="catalog-filters__heading" for="filter-volume">Объём до</label>
										<span class="range-field__value" id="filter-volume-output"><?= (int)$volumeSlider['value'] ?> л</span>
									</div>
									<input class="range-slider"
										id="filter-volume"
										type="range"
										name="volume_max"
										min="<?= (int)$volumeSlider['min'] ?>"
										max="<?= (int)$volumeSlider['max'] ?>"
										step="<?= (int)$volumeSlider['step'] ?>"
										value="<?= (int)$volumeSlider['value'] ?>"
										data-filter-volume
										data-range-output="filter-volume-output"
										data-range-unit="л">
								</div>
							<?php endif; ?>
						</div>

						<fieldset class="catalog-filters__group catalog-filters__fieldset">
							<legend class="catalog-filters__heading">Сезонность</legend>
							<div class="catalog-sidebar__checks">
								<?php foreach ($seasonsList as $seasonKey => $seasonLabel): ?>
									<label class="control">
										<input class="control__input"
											type="checkbox"
											name="season[]"
											value="<?= e($seasonKey) ?>"
											<?= in_array($seasonKey, $filters['seasons'], true) ? 'checked' : '' ?>>
										<span><?= e($seasonLabel) ?></span>
									</label>
								<?php endforeach; ?>
							</div>
						</fieldset>

						<fieldset class="catalog-filters__group catalog-filters__fieldset">
							<legend class="catalog-filters__heading">Назначение</legend>
							<div class="catalog-sidebar__checks">
								<?php foreach ($purposesList as $purposeKey => $purposeLabel): ?>
									<label class="control">
										<input class="control__input"
											type="checkbox"
											name="purpose[]"
											value="<?= e($purposeKey) ?>"
											<?= in_array($purposeKey, $filters['purposes'], true) ? 'checked' : '' ?>>
										<span><?= e($purposeLabel) ?></span>
									</label>
								<?php endforeach; ?>
							</div>
						</fieldset>

						<div class="catalog-filters__actions">
							<noscript>
								<button class="btn btn--primary btn--full" type="submit" data-catalog-submit>Показать</button>
							</noscript>
							<a class="btn btn--secondary btn--full" href="<?= e($resetUrl) ?>" data-catalog-link data-catalog-reset>Сбросить фильтры</a>
						</div>
					</form>
				</aside>

				<section class="catalog-content" aria-label="Список товаров">
					<div class="catalog-planner-cta">
						<div>
							<h2 class="catalog-planner-cta__title">Собираете комплект целиком?</h2>
							<p class="catalog-planner-cta__desc">Умный планировщик подберёт совместимое снаряжение под маршрут и проследит за весом и бюджетом.</p>
						</div>
						<a class="btn btn--primary" href="<?= HOST ?>planner">Открыть планировщик</a>
					</div>

					<div class="catalog-toolbar">
						<div class="catalog-toolbar__left">
							<button class="btn btn--secondary catalog-toolbar__filter-btn" type="button" data-filters-open aria-expanded="false" aria-controls="catalog-filters-panel">
								<svg class="btn__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
									<path d="M4 6h16M7 12h10M10 18h4"></path>
								</svg>
								<span>Фильтры</span>
							</button>
						</div>

						<div class="catalog-toolbar__sort">
							<label class="catalog-toolbar__sort-label" for="catalog-sort">Сортировка:</label>
							<span class="select">
								<select class="input" id="catalog-sort" name="sort" form="catalog-filters-form" data-catalog-sort>
									<?php foreach ($sortsList as $sortKey => $sortConfig): ?>
										<option value="<?= e($sortKey) ?>"<?= $filters['sort'] === $sortKey ? ' selected' : '' ?>>
											<?= e($sortConfig['label']) ?>
										</option>
									<?php endforeach; ?>
								</select>
							</span>
							<noscript>
								<button class="btn btn--secondary btn--sm" type="submit" form="catalog-filters-form">Показать</button>
							</noscript>
						</div>
					</div>

					<div class="catalog-results" data-catalog-results>
						<?php if (!empty($chips)): ?>
							<div class="catalog-chips" aria-label="Активные фильтры">
								<?php foreach ($chips as $chip): ?>
									<a class="chip chip--active" href="<?= e($chip['url']) ?>" aria-label="<?= e($chip['aria_label']) ?>" data-catalog-link>
										<span><?= e($chip['label']) ?></span>
										<span class="chip__remove" aria-hidden="true">
											<svg class="icon icon--xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
												<path d="M18 6L6 18M6 6l12 12"></path>
											</svg>
										</span>
									</a>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>

						<?php if (empty($products)): ?>
							<?php if ($searchQuery !== ''): ?>
								<div class="catalog-empty">
									<h2 class="catalog-empty__title">По запросу «<?= e($searchQuery) ?>» ничего не найдено</h2>
									<p class="catalog-empty__desc">Попробуйте другое название, артикул или сбросьте поиск.</p>
									<a class="btn btn--primary" href="<?= e($clearSearchUrl) ?>" data-catalog-link>Сбросить поиск</a>
								</div>
							<?php elseif ($hasActiveFilters): ?>
								<div class="catalog-empty">
									<h2 class="catalog-empty__title">По выбранным параметрам снаряжение не найдено</h2>
									<p class="catalog-empty__desc">Попробуйте расширить диапазон цены или веса либо сбросьте активные фильтры.</p>
									<a class="btn btn--primary" href="<?= e($resetUrl) ?>" data-catalog-link>Сбросить фильтры</a>
								</div>
							<?php else: ?>
								<div class="catalog-empty">
									<h2 class="catalog-empty__title">В этом разделе пока нет товаров</h2>
									<p class="catalog-empty__desc">
										<?php if ($isCategory): ?>
											В категории «<?= e($activeCategory['name']) ?>» пока нет опубликованных позиций. Посмотрите весь каталог.
										<?php else: ?>
											Каталог скоро наполнится снаряжением NORDWAY.
										<?php endif; ?>
									</p>
									<?php if ($isCategory): ?>
										<a class="btn btn--primary" href="<?= HOST ?>catalog" data-catalog-link>Весь каталог</a>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						<?php else: ?>
							<div class="catalog-grid">
								<?php foreach ($products as $index => $product): ?>
									<?php
									$cardPriority = $index < 3;
									include ROOT . 'templates/components/product-card.tpl';
									?>
								<?php endforeach; ?>
							</div>

							<?php include ROOT . 'templates/components/catalog-pager.tpl'; ?>
						<?php endif; ?>
					</div>
				</section>
			</div>
		</div>
	</main>

	<?php include ROOT . 'templates/partials/footer.tpl'; ?>
</body>

</html>
