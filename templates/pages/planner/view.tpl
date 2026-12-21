<?php
$isKitMode       = ($kit['mode'] ?? 'rules') === 'kit' && !empty($kit['preset_kit']);
$presetKit       = $isKitMode ? $kit['preset_kit'] : null;
$savedTrip       = !empty($kit['saved_trip']) ? $kit['saved_trip'] : null;
$isTripMode      = $savedTrip !== null;
$pageTitle       = $isTripMode
	? $savedTrip['title'] . ' — Планировщик экипировки NORDWAY'
	: ($isKitMode
		? $presetKit['title'] . ' — Планировщик экипировки NORDWAY'
		: 'Умный планировщик экипировки — NORDWAY');
$pageDescription = $isKitMode && $presetKit['description'] !== ''
	? (string)$presetKit['description']
	: 'Подбор туристического комплекта NORDWAY под маршрут, сезон и бюджет с расчётом стоимости и веса.';
$summary         = $kit['summary'];
$cartIds         = $kit['cart_ids'] ?? $kit['selected_ids'];
$ownedIds        = $kit['owned_ids'] ?? [];
$hasAnyAlts      = false;
foreach ($kit['slots'] as $slotCheck) {
	if (!empty($slotCheck['has_alts'])) {
		$hasAnyAlts = true;
		break;
	}
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
	<?php include ROOT . 'templates/partials/head.tpl'; ?>
</head>

<body>
	<?php include ROOT . 'templates/partials/header.tpl'; ?>

	<main class="page" data-planner<?= !empty($saveModal['auto_open']) ? ' data-auto-open-modal="save-trip-modal"' : '' ?>>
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
						<span class="breadcrumbs__current" aria-current="page">Умный планировщик экипировки</span>
					</li>
				</ol>
			</nav>

			<header class="planner-header">
				<h1 class="planner-header__title">Собери своё приключение</h1>
				<p class="planner-header__lead">Укажите условия маршрута — планировщик подберёт обязательное снаряжение, посчитает стоимость и вес комплекта, отметит недостающие категории и позволит исключить то, что у вас уже есть.</p>
			</header>

			<div class="planner-workspace">
				<div class="planner-sidebar-col">
					<section class="planner-form" aria-labelledby="planner-form-heading">
						<div class="planner-form__cover planner-form__cover--photo">
							<img class="planner-form__cover-img"
								src="<?= asset('assets/img/home/planner-banner.webp') ?>"
								alt="Горная долина маршрута — обложка формы параметров"
								width="560"
								height="220"
								loading="eager">
							<div class="planner-form__cover-overlay" aria-hidden="true"></div>
							<div class="planner-form__cover-copy">
								<h2 class="planner-form__cover-title" id="planner-form-heading">Параметры путешествия</h2>
								<p class="planner-form__cover-subtitle">Выберите условия и пересчитайте комплект</p>
							</div>
						</div>

						<form class="planner-form__body" method="get" action="<?= HOST ?>planner" data-planner-form novalidate>
							<?php if ($isTripMode): ?>
								<input type="hidden" name="trip" value="<?= (int)$savedTrip['id'] ?>">
							<?php endif; ?>
							<fieldset class="planner-form__fieldset">
								<legend class="planner-form__legend">Тип путешествия</legend>
								<div class="planner-pill-group">
									<?php foreach ($purposesList as $tripKey => $tripLabel): ?>
										<span class="planner-pill">
											<input class="planner-pill__input"
												id="trip-<?= e($tripKey) ?>"
												type="radio"
												name="trip_type"
												value="<?= e($tripKey) ?>"
												<?= $params['trip_type'] === $tripKey ? 'checked' : '' ?>>
											<label class="planner-pill__label" for="trip-<?= e($tripKey) ?>"><?= e($tripLabel) ?></label>
										</span>
									<?php endforeach; ?>
								</div>
							</fieldset>

							<fieldset class="planner-form__fieldset">
								<legend class="planner-form__legend">Сезон</legend>
								<div class="planner-pill-group">
									<?php foreach ($seasonsList as $seasonKey => $seasonLabel): ?>
										<span class="planner-pill">
											<input class="planner-pill__input"
												id="season-<?= e($seasonKey) ?>"
												type="radio"
												name="season"
												value="<?= e($seasonKey) ?>"
												<?= $params['season'] === $seasonKey ? 'checked' : '' ?>>
											<label class="planner-pill__label" for="season-<?= e($seasonKey) ?>"><?= e($seasonLabel) ?></label>
										</span>
									<?php endforeach; ?>
								</div>
							</fieldset>

							<fieldset class="planner-form__fieldset">
								<legend class="planner-form__legend">Уровень опыта</legend>
								<div class="planner-form__options">
									<?php foreach ($experienceList as $expKey => $expLabel): ?>
										<label class="control">
											<input class="control__input"
												type="radio"
												name="experience"
												value="<?= e($expKey) ?>"
												<?= $params['experience'] === $expKey ? 'checked' : '' ?>>
											<span><?= e($expLabel) ?></span>
										</label>
									<?php endforeach; ?>
								</div>
							</fieldset>

							<div class="range-field">
								<div class="range-field__head">
									<label class="field__label" for="planner-duration">Длительность маршрута</label>
									<span class="range-field__value" id="planner-duration-output"><?= (int)$params['duration'] ?> дн.</span>
								</div>
								<input class="range-slider"
									id="planner-duration"
									type="range"
									name="duration"
									min="<?= (int)$durationBounds['min'] ?>"
									max="<?= (int)$durationBounds['max'] ?>"
									step="1"
									value="<?= (int)$params['duration'] ?>"
									data-planner-duration
									data-range-output="planner-duration-output"
									data-range-unit="дн.">
							</div>

							<fieldset class="planner-form__fieldset">
								<legend class="planner-form__legend">Количество участников</legend>
								<div class="planner-pill-group">
									<?php foreach ($peopleList as $peopleKey => $peopleOption): ?>
										<?php
										$peopleKeyStr = (string)$peopleKey;
										$peopleId     = 'people-' . preg_replace('/[^a-z0-9]+/i', '-', $peopleKeyStr);
										?>
										<span class="planner-pill">
											<input class="planner-pill__input"
												id="<?= e($peopleId) ?>"
												type="radio"
												name="people"
												value="<?= e($peopleKeyStr) ?>"
												<?= (string)$params['people'] === $peopleKeyStr ? 'checked' : '' ?>>
											<label class="planner-pill__label" for="<?= e($peopleId) ?>"><?= e($peopleOption['pill']) ?></label>
										</span>
									<?php endforeach; ?>
								</div>
							</fieldset>

							<div class="range-field">
								<div class="range-field__head">
									<label class="field__label" for="planner-budget">Бюджет комплекта</label>
									<span class="range-field__value" id="planner-budget-output"><?= e(formatPrice((int)$params['budget'])) ?></span>
								</div>
								<input class="range-slider"
									id="planner-budget"
									type="range"
									name="budget"
									min="<?= (int)$budgetBounds['min'] ?>"
									max="<?= (int)$budgetBounds['max'] ?>"
									step="<?= (int)$budgetBounds['step'] ?>"
									value="<?= (int)$params['budget'] ?>"
									data-planner-budget
									data-range-output="planner-budget-output"
									data-range-unit="₽">
							</div>

							<button class="btn btn--primary btn--full" type="submit">Пересчитать комплект</button>
							<?php if ($isTripMode): ?>
								<p class="planner-form__kit-note">Пересчёт обновит параметры маршрута и список альтернатив, не меняя сохранённый состав. Несохранённые замены и отметки «Уже есть» будут сброшены.</p>
							<?php elseif ($isKitMode): ?>
								<p class="planner-form__kit-note">Пересчёт соберёт новый комплект по правилам планировщика с выбранными параметрами вместо готового набора.</p>
							<?php endif; ?>
						</form>
					</section>
				</div>

				<section class="planner-main-col" aria-labelledby="kit-config-heading">
					<div class="kit-config" data-kit-config data-kit-budget="<?= (int)$summary['budget'] ?>">
						<div class="kit-config__params-bar">
							<div class="kit-config__head-row">
								<div class="kit-config__title-group">
									<?php if ($isKitMode && $presetKit['badge'] !== ''): ?>
										<span class="badge badge--accent"><?= e($presetKit['badge']) ?></span>
									<?php endif; ?>
									<h2 class="kit-config__heading" id="kit-config-heading"><?= e($kit['title']) ?></h2>
								</div>
								<?php if ($isTripMode): ?>
									<div class="kit-config__mode-links">
										<a class="kit-config__mode-link" href="<?= HOST ?>account/trips">Мои проекты</a>
										<a class="kit-config__mode-link" href="<?= HOST ?>planner">Подобрать заново</a>
									</div>
								<?php elseif ($isKitMode): ?>
									<div class="kit-config__mode-links">
										<a class="kit-config__mode-link" href="<?= HOST ?>#expert-kits">Другие комплекты</a>
										<a class="kit-config__mode-link" href="<?= HOST ?>planner">Подобрать заново</a>
									</div>
								<?php endif; ?>
							</div>
							<?php if ($isTripMode && $savedTrip['notes'] !== ''): ?>
								<p class="kit-config__lead"><?= nl2br(e($savedTrip['notes'])) ?></p>
							<?php elseif ($isKitMode && $presetKit['description'] !== ''): ?>
								<p class="kit-config__lead"><?= e($presetKit['description']) ?></p>
							<?php endif; ?>
							<div class="kit-config__params-chips" data-kit-params-chips>
								<?php foreach ($kit['chips'] as $chip): ?>
									<span class="badge badge--md"><?= e($chip) ?></span>
								<?php endforeach; ?>
							</div>
						</div>

						<?php if (!$kit['has_rules']): ?>
							<div class="empty-state">
								<p class="empty-state__text">Для этого сочетания пока нет рекомендаций. Выберите другой тип путешествия или сезон, либо подберите снаряжение в каталоге.</p>
								<div class="empty-state__action">
									<a class="btn btn--primary" href="<?= HOST ?>catalog">Перейти в каталог</a>
								</div>
							</div>
						<?php else: ?>
							<?php if (!empty($kit['has_unpublished'])): ?>
								<div class="alert alert--warning" role="alert">
									<svg class="alert__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
										<path d="M12 9v4M12 17h.01M10.3 3.9L1.8 18.5A2 2 0 0 0 3.5 21h17a2 2 0 0 0 1.7-2.5L13.7 3.9a2 2 0 0 0-3.4 0z"></path>
									</svg>
									<div class="alert__content">
										<span class="alert__title">Часть позиций комплекта сейчас недоступна</span>
										<span>В списке показаны только товары, которые есть в каталоге.</span>
									</div>
								</div>
							<?php endif; ?>
							<?php if (!empty($kit['missing_categories'])): ?>
								<div class="alert alert--warning" role="alert" data-kit-missing-alert>
									<svg class="alert__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
										<path d="M12 9v4M12 17h.01M10.3 3.9L1.8 18.5A2 2 0 0 0 3.5 21h17a2 2 0 0 0 1.7-2.5L13.7 3.9a2 2 0 0 0-3.4 0z"></path>
									</svg>
									<div class="alert__content">
										<span class="alert__title">Не хватает обязательных категорий</span>
										<span>Нет подходящих товаров для: <?= e(implode(', ', $kit['missing_categories'])) ?>. Перейдите в нужную категорию каталога по ссылке ниже.</span>
									</div>
								</div>
							<?php endif; ?>

							<div class="alert alert--error" role="alert" data-kit-budget-alert<?= $summary['is_over_budget'] ? '' : ' hidden' ?>>
								<svg class="alert__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
									<circle cx="12" cy="12" r="9"></circle>
									<path d="M12 8v5M12 16h.01"></path>
								</svg>
								<div class="alert__content">
									<span class="alert__title" data-kit-budget-alert-title>Комплект превышает бюджет на <?= e(formatPrice((int)$summary['over_budget_by'])) ?></span>
									<span>Отметьте уже имеющееся снаряжение или замените одну из позиций на более доступную альтернативу.</span>
								</div>
							</div>

							<div class="kit-config__summary" aria-live="polite">
								<div>
									<span class="kit-config__metric-label">Стоимость к покупке</span>
									<span class="kit-config__metric-value" data-kit-total-price><?= e(formatPrice((int)$summary['buy_total'])) ?></span>
								</div>
								<div>
									<span class="kit-config__metric-label">Общий вес снаряжения</span>
									<span class="kit-config__metric-value" data-kit-total-weight><?= $summary['has_weight'] ? e(formatWeightGrams((int)$summary['total_weight_g'])) : '—' ?></span>
								</div>
								<div>
									<span class="kit-config__metric-label">Статус бюджета</span>
									<span class="kit-config__budget-status<?= $summary['is_over_budget'] ? ' kit-config__budget-status--over' : '' ?>" data-kit-budget-note>
										<?php if ($summary['is_over_budget']): ?>
											Сверх бюджета
										<?php elseif ((int)$summary['budget_diff'] > 0): ?>
											В рамках бюджета (запас <?= e(formatPrice((int)$summary['budget_diff'])) ?>)
										<?php else: ?>
											В рамках бюджета
										<?php endif; ?>
									</span>
								</div>
							</div>

							<div class="kit-config__groups" data-kit-items>
								<?php foreach ($kit['slots'] as $slot): ?>
									<div class="kit-config__group">
										<div class="kit-config__group-head">
											<h3 class="kit-config__group-title"><?= e($slot['category_name']) ?></h3>
											<?php if ($slot['is_missing']): ?>
												<span class="badge badge--warning badge--sm">Нет подходящего товара</span>
											<?php elseif (!$isKitMode && !$isTripMode && ($kit['mode'] ?? 'rules') === 'rules'): ?>
												<span class="badge badge--success badge--sm">Обязательная категория</span>
											<?php elseif (count($slot['items']) > 1): ?>
												<span class="badge badge--sm"><?= (int)count($slot['items']) ?> <?= e(pluralRu(count($slot['items']), 'позиция', 'позиции', 'позиций')) ?></span>
											<?php endif; ?>
										</div>

										<?php if ($slot['is_missing']): ?>
											<div class="kit-config__item kit-config__item--missing">
												<div>
													<span class="kit-config__item-cat">Нет подходящего товара</span>
													<h4 class="kit-config__item-title"><?= e($slot['category_name']) ?></h4>
													<span class="kit-config__item-meta">Для сочетания «<?= e($purposesList[$params['trip_type']]) ?>» и «<?= e($seasonsList[$params['season']]) ?>» пока нет опубликованных моделей в этой категории.</span>
												</div>
												<span class="badge badge--warning">Не хватает</span>
												<a class="btn btn--primary btn--sm" href="<?= e($slot['catalog_url']) ?>">Подобрать в каталоге</a>
											</div>
										<?php else: ?>
											<?php foreach ($slot['items'] as $slotItem): ?>
												<?php
												$item          = $slotItem['primary'];
												$isUnavailable = !empty($slotItem['is_unavailable']);
												$isOwnedItem   = !$isUnavailable && !empty($slotItem['is_owned']);
												?>
												<?php if ($isUnavailable): ?>
													<article class="kit-config__item kit-config__item--media kit-config__item--unavailable">
														<div class="kit-config__item-thumb-wrap">
															<?php if ($item['thumb'] !== null): ?>
																<img class="kit-config__item-thumb"
																	src="<?= e($item['thumb_src']) ?>"
																	srcset="<?= e($item['thumb_srcset']) ?>"
																	sizes="64px"
																	alt="<?= e($item['name']) ?>"
																	width="64"
																	height="64"
																	loading="lazy">
															<?php else: ?>
																<div class="kit-config__item-thumb" aria-hidden="true"></div>
															<?php endif; ?>
														</div>

														<div>
															<span class="kit-config__item-cat"><?= e($slot['category_name']) ?></span>
															<h4 class="kit-config__item-title"><?= e($item['name']) ?></h4>
															<span class="kit-config__item-meta">Не входит в расчёт и корзину; при следующем сохранении уйдёт из проекта.</span>
														</div>

														<span class="badge badge--warning badge--sm kit-config__unavailable-badge">Больше не продаётся</span>
													</article>
												<?php else: ?>
													<article class="kit-config__item kit-config__item--media<?= $isOwnedItem ? ' kit-config__item--owned' : '' ?>"
														data-kit-item
														data-slot-id="<?= e($slotItem['item_key']) ?>"
														data-slot-name="<?= e($slot['category_name']) ?>"
														data-product-id="<?= (int)$item['id'] ?>"
														data-price="<?= (int)$item['price'] ?>"
														data-weight="<?= (int)$item['weight_num'] ?>">
														<div class="kit-config__item-thumb-wrap" data-kit-item-thumb-wrap>
															<?php if ($item['thumb'] !== null): ?>
																<img class="kit-config__item-thumb"
																	src="<?= e($item['thumb_src']) ?>"
																	srcset="<?= e($item['thumb_srcset']) ?>"
																	sizes="64px"
																	alt="<?= e($item['name']) ?>"
																	width="64"
																	height="64"
																	loading="lazy"
																	data-kit-item-img>
															<?php else: ?>
																<div class="kit-config__item-thumb" aria-hidden="true"></div>
															<?php endif; ?>
														</div>

														<div>
															<span class="kit-config__item-cat"><?= e($slot['category_name']) ?></span>
															<h4 class="kit-config__item-title">
																<a class="kit-config__item-link" href="<?= e($item['url']) ?>" data-kit-item-link data-kit-item-title><?= e($item['name']) ?></a>
															</h4>
															<span class="kit-config__item-meta" data-kit-item-meta><?= e($item['meta']) ?></span>
														</div>

														<span class="kit-config__item-price" data-kit-item-price><?= e(formatPrice((int)$item['price'])) ?></span>

														<div class="kit-config__item-actions">
															<label class="control">
																<input class="control__input" type="checkbox" data-owned-toggle<?= $isOwnedItem ? ' checked' : '' ?>>
																<span>Уже есть</span>
															</label>
															<?php if (!empty($slotItem['has_alts'])): ?>
																<button class="btn btn--secondary btn--sm"
																	type="button"
																	data-replace-trigger
																	data-modal-open="alt-picker-modal">Заменить</button>
															<?php endif; ?>
														</div>
													</article>

													<?php if (!empty($slotItem['has_alts'])): ?>
														<template data-slot-alternatives="<?= e($slotItem['item_key']) ?>">
															<?php foreach ($slotItem['candidates'] as $candidate): ?>
																<div class="alt-picker-item" data-alt-candidate data-product-id="<?= (int)$candidate['id'] ?>">
																	<?php if ($candidate['thumb'] !== null): ?>
																		<img class="alt-picker-item__thumb"
																			src="<?= e($candidate['thumb_src']) ?>"
																			srcset="<?= e($candidate['thumb_srcset']) ?>"
																			sizes="64px"
																			alt="<?= e($candidate['name']) ?>"
																			width="64"
																			height="64"
																			loading="lazy">
																	<?php else: ?>
																		<div class="alt-picker-item__thumb" aria-hidden="true"></div>
																	<?php endif; ?>
																	<div>
																		<h3 class="alt-picker-item__title"><?= e($candidate['name']) ?></h3>
																		<p class="alt-picker-item__meta">
																			<?= e(formatPrice((int)$candidate['price'])) ?><?= $candidate['meta'] !== '' ? ' / ' . e($candidate['meta']) : '' ?>
																		</p>
																	</div>
																	<button class="btn btn--primary btn--sm"
																		type="button"
																		data-alt-pick
																		data-product-id="<?= (int)$candidate['id'] ?>"
																		data-title="<?= e($candidate['name']) ?>"
																		data-url="<?= e($candidate['url']) ?>"
																		data-meta="<?= e($candidate['meta']) ?>"
																		data-price="<?= (int)$candidate['price'] ?>"
																		data-weight="<?= (int)$candidate['weight_num'] ?>"
																		data-img="<?= e($candidate['thumb_src']) ?>"
																		data-img-srcset="<?= e($candidate['thumb_srcset']) ?>">Выбрать</button>
																</div>
															<?php endforeach; ?>
														</template>
													<?php endif; ?>
												<?php endif; ?>
											<?php endforeach; ?>
										<?php endif; ?>
									</div>
								<?php endforeach; ?>
							</div>

							<?php if (!empty($kit['selected_ids'])): ?>
								<div class="kit-config__footer">
									<?php if (!empty($canSaveTrip)): ?>
										<button class="btn btn--secondary"
											type="button"
											data-kit-save-trip
											data-modal-open="save-trip-modal">Сохранить проект</button>
									<?php endif; ?>
									<form class="kit-config__footer-form" method="post" action="<?= HOST ?>cart/add-kit" data-kit-cart-form>
										<?= csrfField() ?>
										<input type="hidden" name="return_to" value="<?= e($kit['return_path']) ?>">
										<div data-kit-cart-inputs>
											<?php foreach ($cartIds as $productId): ?>
												<input type="hidden" name="product_id[]" value="<?= (int)$productId ?>">
											<?php endforeach; ?>
										</div>
										<div class="kit-config__footer-actions">
											<button class="btn btn--primary btn--lg"
												type="submit"
												data-kit-add-cart<?= (int)$summary['buy_count'] === 0 ? ' disabled' : '' ?>>
												<?php if ((int)$summary['buy_count'] > 0): ?>
													Добавить комплект в корзину (<?= (int)$summary['buy_count'] ?>)
												<?php else: ?>
													Все позиции уже отмечены как имеющиеся
												<?php endif; ?>
											</button>
										</div>
									</form>
								</div>
							<?php endif; ?>
						<?php endif; ?>
					</div>
				</section>
			</div>
		</div>
	</main>

	<?php if ($hasAnyAlts): ?>
		<div class="modal-backdrop" id="alt-picker-modal" hidden>
			<div class="modal modal--md" role="dialog" aria-labelledby="alt-picker-title">
				<div class="modal__header">
					<h2 class="modal__title" id="alt-picker-title" data-alt-picker-title>Заменить позицию на альтернативу</h2>
					<button class="modal__close" type="button" data-modal-close aria-label="Закрыть окно выбора альтернативы">
						<svg class="icon icon--md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
							<path d="M18 6L6 18M6 6l12 12"></path>
						</svg>
					</button>
				</div>
				<div class="modal__body">
					<div class="alt-picker-list" data-alt-picker-list></div>
				</div>
				<div class="modal__footer">
					<button class="btn btn--secondary" type="button" data-modal-close>Закрыть</button>
				</div>
			</div>
		</div>
	<?php endif; ?>

	<?php if (!empty($canSaveTrip)): ?>
		<div class="modal-backdrop" id="save-trip-modal" hidden>
			<div class="modal modal--md" role="dialog" aria-labelledby="save-trip-title-heading">
				<div class="modal__header">
					<h2 class="modal__title" id="save-trip-title-heading">Сохранить проект путешествия</h2>
					<button class="modal__close" type="button" data-modal-close aria-label="Закрыть окно сохранения проекта">
						<svg class="icon icon--md" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
							<path d="M18 6L6 18M6 6l12 12"></path>
						</svg>
					</button>
				</div>
				<form class="planner-save-form" method="post" action="<?= HOST ?>planner/save" data-kit-save-form>
					<?= csrfField() ?>
					<input type="hidden" name="trip_type" value="<?= e($params['trip_type']) ?>">
					<input type="hidden" name="season" value="<?= e($params['season']) ?>">
					<input type="hidden" name="experience" value="<?= e($params['experience']) ?>">
					<input type="hidden" name="duration" value="<?= (int)$params['duration'] ?>">
					<input type="hidden" name="people" value="<?= e((string)$params['people']) ?>">
					<input type="hidden" name="budget" value="<?= (int)$params['budget'] ?>">
					<?php if ((int)$saveModal['kit_id'] > 0): ?>
						<input type="hidden" name="kit_id" value="<?= (int)$saveModal['kit_id'] ?>">
					<?php endif; ?>
					<?php if ((int)$saveModal['trip_id'] > 0): ?>
						<input type="hidden" name="trip_id" value="<?= (int)$saveModal['trip_id'] ?>">
					<?php endif; ?>
					<div data-kit-save-inputs>
						<?php foreach ($kit['selected_ids'] as $productId): ?>
							<input type="hidden" name="product_id[]" value="<?= (int)$productId ?>">
						<?php endforeach; ?>
						<?php foreach ($ownedIds as $ownedId): ?>
							<input type="hidden" name="owned_id[]" value="<?= (int)$ownedId ?>">
						<?php endforeach; ?>
					</div>

					<div class="modal__body">
						<?php if ((int)$saveModal['trip_id'] > 0): ?>
							<fieldset class="planner-save-modes">
								<legend class="field__label">Как сохранить</legend>
								<div class="planner-save-modes__list">
									<label class="control">
										<input class="control__input"
											type="radio"
											name="save_mode"
											value="update"
											<?= $saveModal['save_mode'] === 'update' ? 'checked' : '' ?>>
										<span>Обновить текущий проект</span>
									</label>
									<label class="control">
										<input class="control__input"
											type="radio"
											name="save_mode"
											value="new"
											<?= $saveModal['save_mode'] !== 'update' ? 'checked' : '' ?>>
										<span>Сохранить как новый</span>
									</label>
								</div>
							</fieldset>
						<?php else: ?>
							<input type="hidden" name="save_mode" value="new">
						<?php endif; ?>

						<div class="field">
							<label class="field__label" for="save-trip-title">Название проекта</label>
							<input class="input"
								id="save-trip-title"
								type="text"
								name="title"
								value="<?= e((string)$saveModal['title']) ?>"
								maxlength="<?= (int)SAVED_TRIP_TITLE_MAX ?>"
								placeholder="Например, Алтай в июле"
								required>
						</div>

						<div class="field">
							<label class="field__label" for="save-trip-notes">Заметка к маршруту</label>
							<textarea class="input"
								id="save-trip-notes"
								name="notes"
								rows="3"
								maxlength="<?= (int)SAVED_TRIP_NOTES_MAX ?>"
								placeholder="Нитка маршрута, погода, что взять дополнительно"><?= e((string)$saveModal['notes']) ?></textarea>
						</div>
					</div>

					<div class="modal__footer">
						<button class="btn btn--secondary" type="button" data-modal-close>Отмена</button>
						<button class="btn btn--primary" type="submit">Сохранить проект</button>
					</div>
				</form>
			</div>
		</div>
	<?php endif; ?>

	<?php include ROOT . 'templates/partials/footer.tpl'; ?>
</body>

</html>
