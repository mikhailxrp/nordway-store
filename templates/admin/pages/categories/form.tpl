<?php
$isEdit    = $category !== null;
$pageTitle = ($isEdit ? 'Редактирование категории' : 'Новая категория') . ' — Панель управления NORDWAY';
$actionUrl = $isEdit
	? HOST . 'admin/categories/' . (int)$category['id'] . '/edit'
	: HOST . 'admin/categories/create';
?>
<!DOCTYPE html>
<html lang="ru">

<head>
	<?php include ROOT . 'templates/admin/partials/head.tpl'; ?>
</head>

<body>
	<?php include ROOT . 'templates/admin/partials/header.tpl'; ?>

	<main class="admin-main">
		<form class="admin-form" method="post" action="<?= e($actionUrl) ?>" enctype="multipart/form-data" novalidate>
			<?= csrfField() ?>

			<header class="admin-page-head">
				<div>
					<h1 class="admin-page-head__title">
						<?= $isEdit ? e($category['name']) : 'Новая категория' ?>
					</h1>
					<p class="admin-page-head__subtitle">
						<?php if ($isEdit): ?>
							URL: <span class="data">/catalog/<?= e($category['slug']) ?></span>
						<?php else: ?>
							Заполните название и порядок вывода в каталоге
						<?php endif; ?>
					</p>
				</div>
				<div class="admin-page-head__actions">
					<a class="btn btn--secondary" href="<?= HOST ?>admin/categories">Отмена</a>
					<button class="btn btn--primary" type="submit">
						<?= $isEdit ? 'Сохранить изменения' : 'Создать категорию' ?>
					</button>
				</div>
			</header>

			<?php if (!empty($errors)): ?>
				<div class="alert alert--error" role="alert">
					<svg class="alert__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
						<circle cx="12" cy="12" r="9"></circle>
						<path d="M12 8v5M12 16h.01"></path>
					</svg>
					<div class="alert__content">Проверьте заполнение полей формы и исправьте отмеченные ошибки.</div>
				</div>
			<?php endif; ?>

			<div class="admin-form-layout">
				<div class="admin-form-col">
					<section class="admin-panel" aria-labelledby="category-general-heading">
						<h2 class="admin-panel__title" id="category-general-heading">Основная информация</h2>

						<div class="field">
							<label class="field__label" for="category-name">Название категории</label>
							<input class="input<?= isset($errors['name']) ? ' input--error' : '' ?>"
								id="category-name" type="text" name="name"
								value="<?= e($input['name']) ?>" required maxlength="120"
								<?= isset($errors['name']) ? 'aria-invalid="true" aria-describedby="category-name-error"' : '' ?>>
							<?php if (isset($errors['name'])): ?>
								<span class="field__error" id="category-name-error" role="alert"><?= e($errors['name']) ?></span>
							<?php endif; ?>
						</div>

						<div class="field">
							<label class="field__label" for="category-slug">URL-адрес (slug)</label>
							<input class="input input--mono<?= isset($errors['slug']) ? ' input--error' : '' ?>"
								id="category-slug" type="text" name="slug"
								value="<?= e($input['slug']) ?>" maxlength="120"
								aria-describedby="<?= isset($errors['slug']) ? 'category-slug-error category-slug-hint' : 'category-slug-hint' ?>"
								<?= isset($errors['slug']) ? 'aria-invalid="true"' : '' ?>>
							<span class="field__hint" id="category-slug-hint">Только строчные латинские буквы, цифры и дефис. Оставьте пустым — сформируется из названия.</span>
							<?php if (isset($errors['slug'])): ?>
								<span class="field__error" id="category-slug-error" role="alert"><?= e($errors['slug']) ?></span>
							<?php endif; ?>
						</div>

						<div class="field">
							<label class="field__label" for="category-description">Описание категории</label>
							<textarea class="input<?= isset($errors['description']) ? ' input--error' : '' ?>"
								id="category-description" name="description" rows="4" maxlength="1000"
								<?= isset($errors['description']) ? 'aria-invalid="true" aria-describedby="category-description-error"' : '' ?>><?= e($input['description']) ?></textarea>
							<?php if (isset($errors['description'])): ?>
								<span class="field__error" id="category-description-error" role="alert"><?= e($errors['description']) ?></span>
							<?php endif; ?>
						</div>
					</section>
				</div>

				<div class="admin-form-col">
					<section class="admin-panel" aria-labelledby="category-display-heading">
						<h2 class="admin-panel__title" id="category-display-heading">Порядок в каталоге</h2>

						<div class="field">
							<label class="field__label" for="category-sort-order">Порядок сортировки</label>
							<input class="input tabular-nums<?= isset($errors['sort_order']) ? ' input--error' : '' ?>"
								id="category-sort-order" type="number" name="sort_order"
								value="<?= e($input['sort_order']) ?>"
								aria-describedby="<?= isset($errors['sort_order']) ? 'category-sort-error category-sort-hint' : 'category-sort-hint' ?>"
								<?= isset($errors['sort_order']) ? 'aria-invalid="true"' : '' ?>>
							<span class="field__hint" id="category-sort-hint">Меньшее число выводится выше в боковом меню каталога.</span>
							<?php if (isset($errors['sort_order'])): ?>
								<span class="field__error" id="category-sort-error" role="alert"><?= e($errors['sort_order']) ?></span>
							<?php endif; ?>
						</div>
					</section>

					<section class="admin-panel" aria-labelledby="category-cover-heading">
						<h2 class="admin-panel__title" id="category-cover-heading">Обложка категории</h2>

						<div class="field">
							<label class="field__label" for="category-cover">Изображение для главной страницы</label>
							<div class="image-field">
								<?php if ($cover !== null): ?>
									<div class="image-field__current">
										<img class="image-field__preview" src="<?= e($cover['src']) ?>" srcset="<?= e($cover['srcset']) ?>"
											sizes="160px" width="<?= (int)$cover['width'] ?>" height="<?= (int)$cover['height'] ?>"
											alt="Текущая обложка категории «<?= e($category['name']) ?>»">
										<label class="image-field__remove">
											<input class="image-field__checkbox" type="checkbox" name="cover_remove" value="1">
											Удалить обложку
										</label>
									</div>
								<?php endif; ?>
								<input class="image-field__input<?= isset($errors['cover']) ? ' image-field__input--error' : '' ?>"
									type="file" id="category-cover" name="cover" accept="image/jpeg,image/png,image/webp"
									aria-describedby="<?= isset($errors['cover']) ? 'category-cover-error category-cover-hint' : 'category-cover-hint' ?>"
									<?= isset($errors['cover']) ? 'aria-invalid="true"' : '' ?>>
							</div>
							<span class="field__hint" id="category-cover-hint">
								JPG, PNG или WebP от <?= (int)IMAGE_PRESETS['category_cover']['min_width'] ?>×<?= (int)IMAGE_PRESETS['category_cover']['min_height'] ?> px,
								до <?= e(formatFileSize(IMAGE_MAX_UPLOAD_BYTES)) ?>. Сохраняется в WebP (1x и 2x).<?= $cover !== null ? ' Новый файл заменит текущую обложку.' : '' ?>
							</span>
							<?php if (isset($errors['cover'])): ?>
								<span class="field__error" id="category-cover-error" role="alert"><?= e($errors['cover']) ?></span>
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
