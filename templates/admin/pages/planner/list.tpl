<?php
$pageTitle = 'Правила планировщика — Панель управления NORDWAY';
?>
<!DOCTYPE html>
<html lang="ru">

<head>
	<?php include ROOT . 'templates/admin/partials/head.tpl'; ?>
</head>

<body>
	<?php include ROOT . 'templates/admin/partials/header.tpl'; ?>

	<main class="admin-main">
		<?php if ($success !== null): ?>
			<div class="alert alert--success" role="status" data-alert data-alert-auto-dismiss="5000">
				<svg class="alert__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
					<path d="M20 6L9 17l-5-5"></path>
				</svg>
				<div class="alert__content"><?= e($success) ?></div>
			</div>
		<?php endif; ?>

		<?php if ($error !== null): ?>
			<div class="alert alert--error" role="alert">
				<svg class="alert__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
					<circle cx="12" cy="12" r="9"></circle>
					<path d="M12 8v5M12 16h.01"></path>
				</svg>
				<div class="alert__content"><?= e($error) ?></div>
			</div>
		<?php endif; ?>

		<header class="admin-page-head">
			<div>
				<h1 class="admin-page-head__title">Правила планировщика</h1>
				<p class="admin-page-head__subtitle">
					Обязательные категории экипировки по типу путешествия и сезону. Всего:
					<span class="data"><?= (int)$rulesCount ?></span>
					<?= e(pluralRu($rulesCount, 'правило', 'правила', 'правил')) ?>.
				</p>
			</div>
		</header>

		<section class="admin-panel" aria-labelledby="planner-rule-form-heading">
			<div class="admin-panel__head">
				<h2 class="admin-panel__title" id="planner-rule-form-heading">Добавить правило</h2>
			</div>

			<?php if (empty($categories)): ?>
				<div class="empty-state">
					<p class="empty-state__text">В каталоге пока нет категорий. Создайте категории, чтобы настроить правила подбора экипировки.</p>
					<div class="empty-state__action">
						<a class="btn btn--primary" href="<?= HOST ?>admin/categories/create">Создать категорию</a>
					</div>
				</div>
			<?php else: ?>
				<?php if (!empty($errors)): ?>
					<div class="alert alert--error" role="alert">
						<svg class="alert__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
							<circle cx="12" cy="12" r="9"></circle>
							<path d="M12 8v5M12 16h.01"></path>
						</svg>
						<div class="alert__content">Не удалось добавить правило. Проверьте выбранные параметры ниже.</div>
					</div>
				<?php endif; ?>

				<form class="planner-admin-form" method="post" action="<?= HOST ?>admin/planner" novalidate>
					<?= csrfField() ?>

					<div class="admin-field-grid">
						<div class="field">
							<label class="field__label" for="planner-rule-category">Категория</label>
							<span class="select">
								<select class="input<?= isset($errors['category_id']) ? ' input--error' : '' ?>"
									id="planner-rule-category"
									name="category_id"
									required
									<?= isset($errors['category_id']) ? 'aria-invalid="true" aria-describedby="planner-rule-category-error"' : '' ?>>
									<option value="">Выберите категорию</option>
									<?php foreach ($categories as $category): ?>
										<option value="<?= (int)$category['id'] ?>"<?= (int)$input['category_id'] === (int)$category['id'] ? ' selected' : '' ?>>
											<?= e($category['name']) ?>
										</option>
									<?php endforeach; ?>
								</select>
							</span>
							<?php if (isset($errors['category_id'])): ?>
								<span class="field__error" id="planner-rule-category-error" role="alert"><?= e($errors['category_id']) ?></span>
							<?php endif; ?>
						</div>

						<div class="field">
							<label class="field__label" for="planner-rule-trip">Тип путешествия</label>
							<span class="select">
								<select class="input<?= isset($errors['trip_type']) ? ' input--error' : '' ?>"
									id="planner-rule-trip"
									name="trip_type"
									required
									<?= isset($errors['trip_type']) ? 'aria-invalid="true" aria-describedby="planner-rule-trip-error"' : '' ?>>
									<?php foreach ($purposesList as $tripKey => $tripLabel): ?>
										<option value="<?= e($tripKey) ?>"<?= $input['trip_type'] === $tripKey ? ' selected' : '' ?>>
											<?= e($tripLabel) ?>
										</option>
									<?php endforeach; ?>
								</select>
							</span>
							<?php if (isset($errors['trip_type'])): ?>
								<span class="field__error" id="planner-rule-trip-error" role="alert"><?= e($errors['trip_type']) ?></span>
							<?php endif; ?>
						</div>
					</div>

					<div class="planner-admin-form__row">
						<fieldset class="planner-admin-fieldset"<?= isset($errors['seasons']) ? ' aria-describedby="planner-rule-seasons-error"' : '' ?>>
							<legend class="field__label">Сезоны</legend>
							<div class="admin-check-grid">
								<?php foreach ($seasonsList as $seasonKey => $seasonLabel): ?>
									<label class="control">
										<input class="control__input"
											type="checkbox"
											name="seasons[]"
											value="<?= e($seasonKey) ?>"
											<?= in_array($seasonKey, $input['seasons'], true) ? 'checked' : '' ?>>
										<span><?= e($seasonLabel) ?></span>
									</label>
								<?php endforeach; ?>
							</div>
							<span class="field__hint">Можно отметить сразу несколько сезонов — для каждого создастся отдельное правило.</span>
							<?php if (isset($errors['seasons'])): ?>
								<span class="field__error" id="planner-rule-seasons-error" role="alert"><?= e($errors['seasons']) ?></span>
							<?php endif; ?>
						</fieldset>

						<div class="planner-admin-form__submit">
							<button class="btn btn--primary" type="submit">Добавить правило</button>
						</div>
					</div>
				</form>
			<?php endif; ?>
		</section>

		<section class="admin-panel" aria-labelledby="planner-matrix-heading">
			<div class="admin-panel__head">
				<h2 class="admin-panel__title" id="planner-matrix-heading">Матрица обязательных категорий</h2>
			</div>

			<div class="table-scroll">
				<table class="table planner-matrix">
					<caption class="sr-only">Обязательные категории экипировки по типу путешествия и сезону</caption>
					<thead>
						<tr>
							<th scope="col">Тип путешествия</th>
							<?php foreach ($seasonsList as $seasonLabel): ?>
								<th scope="col"><?= e($seasonLabel) ?></th>
							<?php endforeach; ?>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($purposesList as $tripKey => $tripLabel): ?>
							<tr>
								<th scope="row" class="planner-matrix__row-head"><?= e($tripLabel) ?></th>
								<?php foreach ($seasonsList as $seasonKey => $seasonLabel): ?>
									<?php $cellRules = $matrix[$tripKey][$seasonKey] ?? []; ?>
									<td class="planner-matrix__cell">
										<?php if (empty($cellRules)): ?>
											<span class="planner-matrix__empty" aria-label="Правил нет">—</span>
										<?php else: ?>
											<ul class="planner-matrix__list">
												<?php foreach ($cellRules as $rule): ?>
													<li class="planner-rule-tag">
														<span class="planner-rule-tag__name"><?= e($rule['category_name']) ?></span>
														<form class="inline-form" method="post" action="<?= HOST ?>admin/planner/delete">
															<?= csrfField() ?>
															<input type="hidden" name="id" value="<?= (int)$rule['id'] ?>">
															<button class="planner-rule-tag__remove"
																type="submit"
																aria-label="Удалить правило: <?= e($rule['category_name']) ?> — <?= e($tripLabel) ?>, <?= e($seasonLabel) ?>">
																<svg class="icon icon--xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
																	<path d="M18 6L6 18M6 6l12 12"></path>
																</svg>
															</button>
														</form>
													</li>
												<?php endforeach; ?>
											</ul>
										<?php endif; ?>
									</td>
								<?php endforeach; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</section>
	</main>

	<?php include ROOT . 'templates/admin/partials/footer.tpl'; ?>
</body>

</html>
