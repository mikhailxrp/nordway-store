<?php
$isEdit      = $kit !== null;
$canOpenSite = $isEdit && !empty($isAvailable);
$pageTitle   = ($isEdit ? 'Редактирование комплекта' : 'Новый комплект') . ' — Панель управления NORDWAY';
$actionUrl   = $isEdit
	? HOST . 'admin/kits/' . (int)$kit['id'] . '/edit'
	: HOST . 'admin/kits/create';
$selectedIds = array_map('intval', $input['product_ids']);
?>
<!DOCTYPE html>
<html lang="ru">

<head>
	<?php include ROOT . 'templates/admin/partials/head.tpl'; ?>
</head>

<body>
	<?php include ROOT . 'templates/admin/partials/header.tpl'; ?>

	<main class="admin-main">
		<?php
		$flashItems = ['success' => $success ?? null];
		include ROOT . 'templates/admin/components/flash-stack.tpl';
		?>

		<form class="admin-form" method="post" action="<?= e($actionUrl) ?>" enctype="multipart/form-data" novalidate>
			<?= csrfField() ?>

			<header class="admin-page-head">
				<div>
					<h1 class="admin-page-head__title">
						<?= $isEdit ? e($kit['title']) : 'Новый комплект' ?>
					</h1>
					<p class="admin-page-head__subtitle">
						<?php if ($isEdit): ?>
							Обновлён <?= e(formatUtcDateTime((string)$kit['updated_at'])) ?>
						<?php else: ?>
							Готовый набор снаряжения: параметры маршрута, обложка и состав из каталога
						<?php endif; ?>
					</p>
				</div>
				<div class="admin-page-head__actions">
					<a class="btn btn--secondary" href="<?= HOST ?>admin/kits">К списку</a>
					<?php if ($canOpenSite): ?>
						<a class="btn btn--ghost" href="<?= HOST ?>planner?kit=<?= e($kit['slug']) ?>" target="_blank" rel="noopener noreferrer">Открыть на сайте</a>
					<?php endif; ?>
					<button class="btn btn--primary" type="submit">
						<?= $isEdit ? 'Сохранить комплект' : 'Создать комплект' ?>
					</button>
				</div>
			</header>

			<?php if (!empty($errors)): ?>
				<div class="alert alert--error" role="alert">
					<svg class="alert__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
						<circle cx="12" cy="12" r="9"></circle>
						<path d="M12 8v5M12 16h.01"></path>
					</svg>
					<div class="alert__content">Проверьте поля, отмеченные ниже.</div>
				</div>
			<?php endif; ?>

			<div class="admin-form-layout">
				<div class="admin-form-col">
					<section class="admin-panel" aria-labelledby="kit-main-heading">
						<h2 class="admin-panel__title" id="kit-main-heading">Основное</h2>

						<div class="field">
							<label class="field__label" for="kit-title">Название</label>
							<input class="input<?= isset($errors['title']) ? ' input--error' : '' ?>"
								id="kit-title" type="text" name="title"
								value="<?= e($input['title']) ?>" required maxlength="200"
								<?= isset($errors['title']) ? 'aria-invalid="true" aria-describedby="kit-title-error"' : '' ?>>
							<?php if (isset($errors['title'])): ?>
								<span class="field__error" id="kit-title-error" role="alert"><?= e($errors['title']) ?></span>
							<?php endif; ?>
						</div>

						<div class="admin-field-grid">
							<div class="field">
								<label class="field__label" for="kit-slug">Адрес комплекта (slug)</label>
								<input class="input input--mono<?= isset($errors['slug']) ? ' input--error' : '' ?>"
									id="kit-slug" type="text" name="slug"
									value="<?= e($input['slug']) ?>" maxlength="120"
									aria-describedby="<?= isset($errors['slug']) ? 'kit-slug-error kit-slug-hint' : 'kit-slug-hint' ?>"
									<?= isset($errors['slug']) ? 'aria-invalid="true"' : '' ?>>
								<span class="field__hint" id="kit-slug-hint">Пустой — сформируется из названия. Ссылка: /planner?kit=адрес.</span>
								<?php if (isset($errors['slug'])): ?>
									<span class="field__error" id="kit-slug-error" role="alert"><?= e($errors['slug']) ?></span>
								<?php endif; ?>
							</div>

							<div class="field">
								<label class="field__label" for="kit-badge">Бейдж</label>
								<input class="input<?= isset($errors['badge']) ? ' input--error' : '' ?>"
									id="kit-badge" type="text" name="badge"
									value="<?= e($input['badge']) ?>" maxlength="60"
									aria-describedby="<?= isset($errors['badge']) ? 'kit-badge-error kit-badge-hint' : 'kit-badge-hint' ?>"
									<?= isset($errors['badge']) ? 'aria-invalid="true"' : '' ?>>
								<span class="field__hint" id="kit-badge-hint">Короткая метка, например «Для новичков» или «Экспедиция».</span>
								<?php if (isset($errors['badge'])): ?>
									<span class="field__error" id="kit-badge-error" role="alert"><?= e($errors['badge']) ?></span>
								<?php endif; ?>
							</div>
						</div>

						<div class="field">
							<label class="field__label" for="kit-description">Описание</label>
							<textarea class="input<?= isset($errors['description']) ? ' input--error' : '' ?>"
								id="kit-description" name="description" rows="4" maxlength="500"
								aria-describedby="<?= isset($errors['description']) ? 'kit-description-error kit-description-hint' : 'kit-description-hint' ?>"
								<?= isset($errors['description']) ? 'aria-invalid="true"' : '' ?>><?= e($input['description']) ?></textarea>
							<span class="field__hint" id="kit-description-hint">1–2 предложения для карточки на главной и блока в статье.</span>
							<?php if (isset($errors['description'])): ?>
								<span class="field__error" id="kit-description-error" role="alert"><?= e($errors['description']) ?></span>
							<?php endif; ?>
						</div>
					</section>

					<section class="admin-panel" aria-labelledby="kit-route-heading">
						<h2 class="admin-panel__title" id="kit-route-heading">Параметры маршрута</h2>

						<div class="admin-field-grid">
							<div class="field">
								<label class="field__label" for="kit-trip-type">Тип маршрута</label>
								<span class="select">
									<select class="input<?= isset($errors['trip_type']) ? ' input--error' : '' ?>"
										id="kit-trip-type" name="trip_type"
										<?= isset($errors['trip_type']) ? 'aria-invalid="true" aria-describedby="kit-trip-type-error"' : '' ?>>
										<?php foreach ($tripTypes as $key => $label): ?>
											<option value="<?= e($key) ?>"<?= $input['trip_type'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
										<?php endforeach; ?>
									</select>
								</span>
								<?php if (isset($errors['trip_type'])): ?>
									<span class="field__error" id="kit-trip-type-error" role="alert"><?= e($errors['trip_type']) ?></span>
								<?php endif; ?>
							</div>

							<div class="field">
								<label class="field__label" for="kit-season">Сезон</label>
								<span class="select">
									<select class="input<?= isset($errors['season']) ? ' input--error' : '' ?>"
										id="kit-season" name="season"
										<?= isset($errors['season']) ? 'aria-invalid="true" aria-describedby="kit-season-error"' : '' ?>>
										<?php foreach ($seasons as $key => $label): ?>
											<option value="<?= e($key) ?>"<?= $input['season'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
										<?php endforeach; ?>
									</select>
								</span>
								<?php if (isset($errors['season'])): ?>
									<span class="field__error" id="kit-season-error" role="alert"><?= e($errors['season']) ?></span>
								<?php endif; ?>
							</div>
						</div>

						<div class="admin-field-grid">
							<div class="field">
								<label class="field__label" for="kit-experience">Уровень опыта</label>
								<span class="select">
									<select class="input<?= isset($errors['experience']) ? ' input--error' : '' ?>"
										id="kit-experience" name="experience"
										<?= isset($errors['experience']) ? 'aria-invalid="true" aria-describedby="kit-experience-error"' : '' ?>>
										<?php foreach ($experiences as $key => $label): ?>
											<option value="<?= e($key) ?>"<?= $input['experience'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
										<?php endforeach; ?>
									</select>
								</span>
								<?php if (isset($errors['experience'])): ?>
									<span class="field__error" id="kit-experience-error" role="alert"><?= e($errors['experience']) ?></span>
								<?php endif; ?>
							</div>

							<div class="field">
								<label class="field__label" for="kit-people">Участники</label>
								<span class="select">
									<select class="input<?= isset($errors['people']) ? ' input--error' : '' ?>"
										id="kit-people" name="people"
										<?= isset($errors['people']) ? 'aria-invalid="true" aria-describedby="kit-people-error"' : '' ?>>
										<?php foreach ($peopleOptions as $key => $meta): ?>
											<option value="<?= e($key) ?>"<?= $input['people'] === $key ? ' selected' : '' ?>><?= e($meta['label']) ?></option>
										<?php endforeach; ?>
									</select>
								</span>
								<?php if (isset($errors['people'])): ?>
									<span class="field__error" id="kit-people-error" role="alert"><?= e($errors['people']) ?></span>
								<?php endif; ?>
							</div>
						</div>

						<div class="admin-field-grid">
							<div class="field">
								<label class="field__label" for="kit-duration">Длительность, дней</label>
								<input class="input tabular-nums<?= isset($errors['duration']) ? ' input--error' : '' ?>"
									id="kit-duration" type="number" name="duration"
									min="<?= (int)PLANNER_DURATION_MIN ?>" max="<?= (int)PLANNER_DURATION_MAX ?>"
									value="<?= (int)$input['duration'] ?>" required
									aria-describedby="<?= isset($errors['duration']) ? 'kit-duration-error kit-duration-hint' : 'kit-duration-hint' ?>"
									<?= isset($errors['duration']) ? 'aria-invalid="true"' : '' ?>>
								<span class="field__hint" id="kit-duration-hint">От <?= (int)PLANNER_DURATION_MIN ?> до <?= (int)PLANNER_DURATION_MAX ?> дней.</span>
								<?php if (isset($errors['duration'])): ?>
									<span class="field__error" id="kit-duration-error" role="alert"><?= e($errors['duration']) ?></span>
								<?php endif; ?>
							</div>

							<div class="field">
								<label class="field__label" for="kit-budget">Ориентир бюджета, ₽</label>
								<input class="input tabular-nums<?= isset($errors['budget']) ? ' input--error' : '' ?>"
									id="kit-budget" type="number" name="budget"
									min="<?= (int)PLANNER_BUDGET_MIN ?>" max="<?= (int)PLANNER_BUDGET_MAX ?>" step="1000"
									value="<?= (int)$input['budget'] ?>" required
									aria-describedby="<?= isset($errors['budget']) ? 'kit-budget-error kit-budget-hint' : 'kit-budget-hint' ?>"
									<?= isset($errors['budget']) ? 'aria-invalid="true"' : '' ?>>
								<span class="field__hint" id="kit-budget-hint">От <?= e(formatPrice(PLANNER_BUDGET_MIN)) ?> до <?= e(formatPrice(PLANNER_BUDGET_MAX)) ?>.</span>
								<?php if (isset($errors['budget'])): ?>
									<span class="field__error" id="kit-budget-error" role="alert"><?= e($errors['budget']) ?></span>
								<?php endif; ?>
							</div>
						</div>
					</section>

					<section class="admin-panel" aria-labelledby="kit-products-heading">
						<h2 class="admin-panel__title" id="kit-products-heading">Состав комплекта</h2>
						<p class="text-small">От 1 до <?= (int)KIT_PRODUCTS_LIMIT ?> товаров из каталога. Сумма и вес пересчитываются автоматически по опубликованным позициям.</p>

						<fieldset class="admin-picker<?= isset($errors['product_ids']) ? ' admin-picker--error' : '' ?>"
							<?= isset($errors['product_ids']) ? 'aria-describedby="kit-products-error"' : '' ?>>
							<legend class="sr-only">Товары комплекта</legend>
							<?php if (empty($productGroups)): ?>
								<p class="text-small">В каталоге пока нет товаров.</p>
							<?php endif; ?>
							<?php foreach ($productGroups as $groupName => $groupProducts): ?>
								<div class="admin-picker__group">
									<p class="admin-picker__group-title"><?= e($groupName) ?></p>
									<?php foreach ($groupProducts as $pickProduct): ?>
										<label class="control admin-picker__item">
											<input class="control__input" type="checkbox" name="product_ids[]"
												value="<?= (int)$pickProduct['id'] ?>"<?= in_array((int)$pickProduct['id'], $selectedIds, true) ? ' checked' : '' ?>>
											<span>
												<?= e($pickProduct['name']) ?>
												<?php if ((int)$pickProduct['is_published'] !== 1): ?>
													<span class="badge badge--warning badge--sm">черновик</span>
												<?php endif; ?>
											</span>
										</label>
									<?php endforeach; ?>
								</div>
							<?php endforeach; ?>
						</fieldset>
						<?php if (isset($errors['product_ids'])): ?>
							<span class="field__error" id="kit-products-error" role="alert"><?= e($errors['product_ids']) ?></span>
						<?php endif; ?>
					</section>
				</div>

				<div class="admin-form-col">
					<section class="admin-panel" aria-labelledby="kit-publish-heading">
						<h2 class="admin-panel__title" id="kit-publish-heading">Публикация</h2>

						<div class="admin-field-grid">
							<div class="field">
								<label class="field__label" for="kit-status">Статус</label>
								<span class="select">
									<select class="input<?= isset($errors['status']) ? ' input--error' : '' ?>"
										id="kit-status" name="status"
										<?= isset($errors['status']) ? 'aria-invalid="true" aria-describedby="kit-status-error"' : '' ?>>
										<option value="published"<?= $input['status'] === 'published' ? ' selected' : '' ?>>Опубликован</option>
										<option value="draft"<?= $input['status'] === 'draft' ? ' selected' : '' ?>>Черновик</option>
									</select>
								</span>
								<?php if (isset($errors['status'])): ?>
									<span class="field__error" id="kit-status-error" role="alert"><?= e($errors['status']) ?></span>
								<?php endif; ?>
							</div>

							<div class="field">
								<label class="field__label" for="kit-sort-order">Порядок</label>
								<input class="input tabular-nums<?= isset($errors['sort_order']) ? ' input--error' : '' ?>"
									id="kit-sort-order" type="number" name="sort_order" min="0" max="999"
									value="<?= (int)$input['sort_order'] ?>"
									aria-describedby="<?= isset($errors['sort_order']) ? 'kit-sort-order-error kit-sort-order-hint' : 'kit-sort-order-hint' ?>"
									<?= isset($errors['sort_order']) ? 'aria-invalid="true"' : '' ?>>
								<span class="field__hint" id="kit-sort-order-hint">Меньше — выше на главной.</span>
								<?php if (isset($errors['sort_order'])): ?>
									<span class="field__error" id="kit-sort-order-error" role="alert"><?= e($errors['sort_order']) ?></span>
								<?php endif; ?>
							</div>
						</div>
					</section>

					<section class="admin-panel" aria-labelledby="kit-cover-heading">
						<h2 class="admin-panel__title" id="kit-cover-heading">Обложка</h2>

						<div class="field">
							<label class="field__label" for="kit-cover">Фото для карточки комплекта</label>
							<div class="image-field">
								<?php if ($cover !== null): ?>
									<div class="image-field__current">
										<img class="image-field__preview" src="<?= e($cover['src']) ?>" srcset="<?= e($cover['srcset']) ?>"
											sizes="160px" width="<?= (int)$cover['width'] ?>" height="<?= (int)$cover['height'] ?>"
											alt="Текущая обложка комплекта «<?= e($kit['title']) ?>»">
										<label class="image-field__remove">
											<input class="image-field__checkbox" type="checkbox" name="cover_remove" value="1">
											Удалить обложку
										</label>
									</div>
								<?php endif; ?>
								<input class="image-field__input<?= isset($errors['cover']) ? ' image-field__input--error' : '' ?>"
									type="file" id="kit-cover" name="cover" accept="image/jpeg,image/png,image/webp"
									aria-describedby="<?= isset($errors['cover']) ? 'kit-cover-error kit-cover-hint' : 'kit-cover-hint' ?>"
									<?= isset($errors['cover']) ? 'aria-invalid="true"' : '' ?>>
							</div>
							<span class="field__hint" id="kit-cover-hint">
								JPG, PNG или WebP от <?= (int)IMAGE_PRESETS['kit_cover']['min_width'] ?>×<?= (int)IMAGE_PRESETS['kit_cover']['min_height'] ?> px,
								до <?= e(formatFileSize(IMAGE_MAX_UPLOAD_BYTES)) ?>.<?= $cover !== null ? ' Новый файл заменит текущую обложку.' : '' ?>
							</span>
							<?php if (isset($errors['cover'])): ?>
								<span class="field__error" id="kit-cover-error" role="alert"><?= e($errors['cover']) ?></span>
							<?php elseif ($coverNotice !== ''): ?>
								<span class="field__error" role="alert"><?= e($coverNotice) ?></span>
							<?php endif; ?>
						</div>
					</section>
				</div>
			</div>
		</form>
	</main>

	<?php include ROOT . 'templates/admin/partials/footer.tpl'; ?>
</body>

</html>
