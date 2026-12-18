<?php
$isEdit      = $post !== null;
$isPublished = $isEdit && $post['status'] === 'published';
$pageTitle   = ($isEdit ? 'Редактирование статьи' : 'Новая статья') . ' — Панель управления NORDWAY';
$actionUrl   = $isEdit
	? HOST . 'admin/blog/' . (int)$post['id'] . '/edit'
	: HOST . 'admin/blog/create';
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
						<?= $isEdit ? e($post['title']) : 'Новая статья' ?>
					</h1>
					<p class="admin-page-head__subtitle">
						<?php if ($isEdit): ?>
							Обновлена <?= e(formatUtcDateTime((string)$post['updated_at'])) ?>
						<?php else: ?>
							Короткая статья для журнала: заголовок, анонс, текст и товары к ней
						<?php endif; ?>
					</p>
				</div>
				<div class="admin-page-head__actions">
					<a class="btn btn--secondary" href="<?= HOST ?>admin/blog">К списку</a>
					<?php if ($isPublished): ?>
						<a class="btn btn--ghost" href="<?= HOST ?>journal/<?= e($post['slug']) ?>" target="_blank" rel="noopener noreferrer">Открыть на сайте</a>
					<?php endif; ?>
					<button class="btn btn--primary" type="submit">
						<?= $isEdit ? 'Сохранить статью' : 'Создать статью' ?>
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
					<section class="admin-panel" aria-labelledby="post-text-heading">
						<h2 class="admin-panel__title" id="post-text-heading">Текст статьи</h2>

						<div class="field">
							<label class="field__label" for="post-title">Заголовок</label>
							<input class="input<?= isset($errors['title']) ? ' input--error' : '' ?>"
								id="post-title" type="text" name="title"
								value="<?= e($input['title']) ?>" required maxlength="200"
								<?= isset($errors['title']) ? 'aria-invalid="true" aria-describedby="post-title-error"' : '' ?>>
							<?php if (isset($errors['title'])): ?>
								<span class="field__error" id="post-title-error" role="alert"><?= e($errors['title']) ?></span>
							<?php endif; ?>
						</div>

						<div class="field">
							<label class="field__label" for="post-slug">Адрес статьи (slug)</label>
							<input class="input input--mono<?= isset($errors['slug']) ? ' input--error' : '' ?>"
								id="post-slug" type="text" name="slug"
								value="<?= e($input['slug']) ?>" maxlength="200"
								aria-describedby="<?= isset($errors['slug']) ? 'post-slug-error post-slug-hint' : 'post-slug-hint' ?>"
								<?= isset($errors['slug']) ? 'aria-invalid="true"' : '' ?>>
							<span class="field__hint" id="post-slug-hint">Оставьте пустым — сформируется из заголовка. Статья откроется по адресу /journal/адрес.</span>
							<?php if (isset($errors['slug'])): ?>
								<span class="field__error" id="post-slug-error" role="alert"><?= e($errors['slug']) ?></span>
							<?php endif; ?>
						</div>

						<div class="field">
							<label class="field__label" for="post-excerpt">Анонс</label>
							<textarea class="input<?= isset($errors['excerpt']) ? ' input--error' : '' ?>"
								id="post-excerpt" name="excerpt" rows="3" maxlength="400"
								aria-describedby="<?= isset($errors['excerpt']) ? 'post-excerpt-error post-excerpt-hint' : 'post-excerpt-hint' ?>"
								<?= isset($errors['excerpt']) ? 'aria-invalid="true"' : '' ?>><?= e($input['excerpt']) ?></textarea>
							<span class="field__hint" id="post-excerpt-hint">1–2 предложения: выводится в карточке и под заголовком статьи.</span>
							<?php if (isset($errors['excerpt'])): ?>
								<span class="field__error" id="post-excerpt-error" role="alert"><?= e($errors['excerpt']) ?></span>
							<?php endif; ?>
						</div>

						<div class="field">
							<label class="field__label" for="post-content">Текст</label>
							<textarea class="input admin-article-editor"
								id="post-content" name="content" rows="18"
								aria-describedby="post-content-hint"><?= e($input['content']) ?></textarea>
							<div class="admin-markup-hint" id="post-content-hint">
								<p class="admin-markup-hint__title">Как оформить текст</p>
								<dl class="admin-markup-hint__list">
									<div class="admin-markup-hint__row">
										<dt><code>## Заголовок</code></dt>
										<dd>подзаголовок раздела</dd>
									</div>
									<div class="admin-markup-hint__row">
										<dt><code>- пункт</code></dt>
										<dd>список, по строке на пункт</dd>
									</div>
									<div class="admin-markup-hint__row">
										<dt><code>&gt; текст</code></dt>
										<dd>врезка «Совет»</dd>
									</div>
									<div class="admin-markup-hint__row">
										<dt>пустая строка</dt>
										<dd>новый абзац</dd>
									</div>
								</dl>
							</div>
						</div>
					</section>
				</div>

				<div class="admin-form-col">
					<section class="admin-panel" aria-labelledby="post-publish-heading">
						<h2 class="admin-panel__title" id="post-publish-heading">Публикация</h2>

						<div class="admin-field-grid">
							<div class="field">
								<label class="field__label" for="post-status">Статус</label>
								<span class="select">
									<select class="input<?= isset($errors['status']) ? ' input--error' : '' ?>"
										id="post-status" name="status"
										<?= isset($errors['status']) ? 'aria-invalid="true" aria-describedby="post-status-error"' : '' ?>>
										<option value="published"<?= $input['status'] === 'published' ? ' selected' : '' ?>>Опубликована</option>
										<option value="draft"<?= $input['status'] === 'draft' ? ' selected' : '' ?>>Черновик</option>
									</select>
								</span>
								<?php if (isset($errors['status'])): ?>
									<span class="field__error" id="post-status-error" role="alert"><?= e($errors['status']) ?></span>
								<?php endif; ?>
							</div>

							<div class="field">
								<label class="field__label" for="post-position">Позиция</label>
								<input class="input tabular-nums<?= isset($errors['position']) ? ' input--error' : '' ?>"
									id="post-position" type="number" name="position" min="1" max="999"
									value="<?= (int)$input['position'] ?>"
									aria-describedby="<?= isset($errors['position']) ? 'post-position-error post-position-hint' : 'post-position-hint' ?>"
									<?= isset($errors['position']) ? 'aria-invalid="true"' : '' ?>>
								<span class="field__hint" id="post-position-hint">Меньше — выше в журнале.</span>
								<?php if (isset($errors['position'])): ?>
									<span class="field__error" id="post-position-error" role="alert"><?= e($errors['position']) ?></span>
								<?php endif; ?>
							</div>
						</div>

						<div class="field">
							<label class="field__label" for="post-rubric">Рубрика</label>
							<span class="select">
								<select class="input<?= isset($errors['rubric']) ? ' input--error' : '' ?>"
									id="post-rubric" name="rubric"
									<?= isset($errors['rubric']) ? 'aria-invalid="true" aria-describedby="post-rubric-error"' : '' ?>>
									<?php foreach ($rubrics as $rubricKey => $rubricLabel): ?>
										<option value="<?= e($rubricKey) ?>"<?= $input['rubric'] === $rubricKey ? ' selected' : '' ?>><?= e($rubricLabel) ?></option>
									<?php endforeach; ?>
								</select>
							</span>
							<?php if (isset($errors['rubric'])): ?>
								<span class="field__error" id="post-rubric-error" role="alert"><?= e($errors['rubric']) ?></span>
							<?php endif; ?>
						</div>

						<div class="field">
							<label class="field__label" for="post-trip-type">Тип похода для планировщика</label>
							<span class="select">
								<select class="input<?= isset($errors['trip_type']) ? ' input--error' : '' ?>"
									id="post-trip-type" name="trip_type"
									aria-describedby="<?= isset($errors['trip_type']) ? 'post-trip-type-error post-trip-type-hint' : 'post-trip-type-hint' ?>"
									<?= isset($errors['trip_type']) ? 'aria-invalid="true"' : '' ?>>
									<option value="">Не задан</option>
									<?php foreach ($tripTypes as $tripKey => $tripLabel): ?>
										<option value="<?= e($tripKey) ?>"<?= $input['trip_type'] === $tripKey ? ' selected' : '' ?>><?= e($tripLabel) ?></option>
									<?php endforeach; ?>
								</select>
							</span>
							<span class="field__hint" id="post-trip-type-hint">Кнопка «Собрать комплект» в статье откроет планировщик с этим типом.</span>
							<?php if (isset($errors['trip_type'])): ?>
								<span class="field__error" id="post-trip-type-error" role="alert"><?= e($errors['trip_type']) ?></span>
							<?php endif; ?>
						</div>

						<div class="field">
							<label class="field__label" for="post-kit">Готовый комплект</label>
							<span class="select">
								<select class="input<?= isset($errors['kit_id']) ? ' input--error' : '' ?>"
									id="post-kit" name="kit_id"
									aria-describedby="<?= isset($errors['kit_id']) ? 'post-kit-error post-kit-hint' : 'post-kit-hint' ?>"
									<?= isset($errors['kit_id']) ? 'aria-invalid="true"' : '' ?>>
									<option value="">Не выбран</option>
									<?php foreach ($kits as $kitOption): ?>
										<option value="<?= (int)$kitOption['id'] ?>"<?= (int)($input['kit_id'] ?? 0) === (int)$kitOption['id'] ? ' selected' : '' ?>>
											<?= e($kitOption['title']) ?><?= $kitOption['status'] !== 'published' ? ' (черновик)' : '' ?>
										</option>
									<?php endforeach; ?>
								</select>
							</span>
							<span class="field__hint" id="post-kit-hint">Опубликованный комплект с товарами выведется блоком под текстом статьи.</span>
							<?php if (isset($errors['kit_id'])): ?>
								<span class="field__error" id="post-kit-error" role="alert"><?= e($errors['kit_id']) ?></span>
							<?php endif; ?>
						</div>
					</section>

					<section class="admin-panel" aria-labelledby="post-cover-heading">
						<h2 class="admin-panel__title" id="post-cover-heading">Обложка</h2>

						<div class="field">
							<label class="field__label" for="post-cover">Фото для карточки и шапки статьи</label>
							<div class="image-field">
								<?php if ($cover !== null): ?>
									<div class="image-field__current">
										<img class="image-field__preview" src="<?= e($cover['src']) ?>" srcset="<?= e($cover['srcset']) ?>"
											sizes="160px" width="<?= (int)$cover['width'] ?>" height="<?= (int)$cover['height'] ?>"
											alt="Текущая обложка статьи «<?= e($post['title']) ?>»">
										<label class="image-field__remove">
											<input class="image-field__checkbox" type="checkbox" name="cover_remove" value="1">
											Удалить обложку
										</label>
									</div>
								<?php endif; ?>
								<input class="image-field__input<?= isset($errors['cover']) ? ' image-field__input--error' : '' ?>"
									type="file" id="post-cover" name="cover" accept="image/jpeg,image/png,image/webp"
									aria-describedby="<?= isset($errors['cover']) ? 'post-cover-error post-cover-hint' : 'post-cover-hint' ?>"
									<?= isset($errors['cover']) ? 'aria-invalid="true"' : '' ?>>
							</div>
							<span class="field__hint" id="post-cover-hint">
								JPG, PNG или WebP от <?= (int)IMAGE_PRESETS['post_cover']['min_width'] ?>×<?= (int)IMAGE_PRESETS['post_cover']['min_height'] ?> px,
								до <?= e(formatFileSize(IMAGE_MAX_UPLOAD_BYTES)) ?>. Лучше горизонтальное фото 16:9.<?= $cover !== null ? ' Новый файл заменит текущую обложку.' : '' ?>
							</span>
							<?php if (isset($errors['cover'])): ?>
								<span class="field__error" id="post-cover-error" role="alert"><?= e($errors['cover']) ?></span>
							<?php elseif ($coverNotice !== ''): ?>
								<span class="field__error" role="alert"><?= e($coverNotice) ?></span>
							<?php endif; ?>
						</div>
					</section>

					<section class="admin-panel" aria-labelledby="post-products-heading">
						<h2 class="admin-panel__title" id="post-products-heading">Снаряжение из статьи</h2>
						<p class="text-small">До <?= (int)POST_PRODUCTS_LIMIT ?> товаров — выводятся рядом с текстом. Черновики на сайте не показываются.</p>

						<fieldset class="admin-picker<?= isset($errors['product_ids']) ? ' admin-picker--error' : '' ?>"
							<?= isset($errors['product_ids']) ? 'aria-describedby="post-products-error"' : '' ?>>
							<legend class="sr-only">Товары статьи</legend>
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
							<span class="field__error" id="post-products-error" role="alert"><?= e($errors['product_ids']) ?></span>
						<?php endif; ?>
					</section>
				</div>
			</div>
		</form>
	</main>

	<?php include ROOT . 'templates/admin/partials/footer.tpl'; ?>
</body>

</html>
