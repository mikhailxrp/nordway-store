<?php
$isEdit      = $product !== null;
$isPublished = $isEdit && (int)$product['is_published'] === 1;
$pageTitle   = ($isEdit ? 'Редактирование товара' : 'Новый товар') . ' — Панель управления NORDWAY';
$actionUrl   = $isEdit
	? HOST . 'admin/products/' . (int)$product['id'] . '/edit'
	: HOST . 'admin/products/create';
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
		$flashItems = ['success' => $success];
		include ROOT . 'templates/admin/components/flash-stack.tpl';
		?>

		<?php if (empty($categories)): ?>
			<div class="alert alert--warning" role="alert">
				<svg class="alert__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false">
					<path d="M12 9v4M12 17h.01"></path>
					<path d="M10.3 3.9L1.8 18.5A2 2 0 0 0 3.5 21h17a2 2 0 0 0 1.7-2.5L13.7 3.9a2 2 0 0 0-3.4 0Z"></path>
				</svg>
				<div class="alert__content">
					Сначала создайте хотя бы одну категорию в разделе <a href="<?= HOST ?>admin/categories/create">Категории</a>.
				</div>
			</div>
		<?php endif; ?>

		<form class="admin-form" method="post" action="<?= e($actionUrl) ?>" enctype="multipart/form-data" novalidate>
			<?= csrfField() ?>

			<header class="admin-page-head">
				<div>
					<h1 class="admin-page-head__title">
						<?= $isEdit ? e($product['name']) : 'Новый товар' ?>
					</h1>
					<p class="admin-page-head__subtitle">
						<?php if ($isEdit): ?>
							Артикул: <span class="data"><?= e($product['sku']) ?></span>, обновлён <?= e(formatUtcDateTime($product['updated_at'])) ?>
						<?php else: ?>
							Заполните данные товара, outdoor-характеристики и загрузите фотографии
						<?php endif; ?>
					</p>
				</div>
				<div class="admin-page-head__actions">
					<a class="btn btn--secondary" href="<?= HOST ?>admin/products">Отмена</a>
					<?php if ($isPublished): ?>
						<a class="btn btn--ghost" href="<?= HOST ?>product/<?= e($product['slug']) ?>" target="_blank" rel="noopener noreferrer">Предпросмотр</a>
					<?php endif; ?>
					<button class="btn btn--primary" type="submit"<?= empty($categories) ? ' disabled' : '' ?>>
						<?= $isEdit ? 'Сохранить изменения' : 'Создать товар' ?>
					</button>
				</div>
			</header>

			<?php if (!empty($errors) || !empty($variantErrors)): ?>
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
					<section class="admin-panel" aria-labelledby="form-general-heading">
						<h2 class="admin-panel__title" id="form-general-heading">Основная информация</h2>

						<div class="field">
							<label class="field__label" for="product-name">Название товара</label>
							<input class="input<?= isset($errors['name']) ? ' input--error' : '' ?>"
								id="product-name" type="text" name="name"
								value="<?= e($input['name']) ?>" required maxlength="200"
								<?= isset($errors['name']) ? 'aria-invalid="true" aria-describedby="product-name-error"' : '' ?>>
							<?php if (isset($errors['name'])): ?>
								<span class="field__error" id="product-name-error" role="alert"><?= e($errors['name']) ?></span>
							<?php endif; ?>
						</div>

						<div class="admin-field-grid">
							<div class="field">
								<label class="field__label" for="product-slug">URL-адрес (slug)</label>
								<input class="input input--mono<?= isset($errors['slug']) ? ' input--error' : '' ?>"
									id="product-slug" type="text" name="slug"
									value="<?= e($input['slug']) ?>" maxlength="200"
									aria-describedby="<?= isset($errors['slug']) ? 'product-slug-error product-slug-hint' : 'product-slug-hint' ?>"
									<?= isset($errors['slug']) ? 'aria-invalid="true"' : '' ?>>
								<span class="field__hint" id="product-slug-hint">Оставьте пустым — сформируется из названия.</span>
								<?php if (isset($errors['slug'])): ?>
									<span class="field__error" id="product-slug-error" role="alert"><?= e($errors['slug']) ?></span>
								<?php endif; ?>
							</div>

							<div class="field">
								<label class="field__label" for="product-sku">Артикул (SKU)</label>
								<input class="input input--mono<?= isset($errors['sku']) ? ' input--error' : '' ?>"
									id="product-sku" type="text" name="sku"
									value="<?= e($input['sku']) ?>" required maxlength="64"
									placeholder="Например: NW-TRV65-GR"
									<?= isset($errors['sku']) ? 'aria-invalid="true" aria-describedby="product-sku-error"' : '' ?>>
								<?php if (isset($errors['sku'])): ?>
									<span class="field__error" id="product-sku-error" role="alert"><?= e($errors['sku']) ?></span>
								<?php endif; ?>
							</div>
						</div>

						<div class="field">
							<label class="field__label" for="product-category">Категория</label>
							<span class="select">
								<select class="input<?= isset($errors['category_id']) ? ' input--error' : '' ?>"
									id="product-category" name="category_id" required
									<?= isset($errors['category_id']) ? 'aria-invalid="true" aria-describedby="product-category-error"' : '' ?>>
									<option value="">Выберите категорию</option>
									<?php foreach ($categories as $category): ?>
										<option value="<?= (int)$category['id'] ?>"<?= (string)$category['id'] === (string)$input['category_id'] ? ' selected' : '' ?>>
											<?= e($category['name']) ?>
										</option>
									<?php endforeach; ?>
								</select>
							</span>
							<?php if (isset($errors['category_id'])): ?>
								<span class="field__error" id="product-category-error" role="alert"><?= e($errors['category_id']) ?></span>
							<?php endif; ?>
						</div>

						<div class="field">
							<label class="field__label" for="product-short">Краткое описание для карточки</label>
							<textarea class="input<?= isset($errors['short_description']) ? ' input--error' : '' ?>"
								id="product-short" name="short_description" rows="3" maxlength="600"
								<?= isset($errors['short_description']) ? 'aria-invalid="true" aria-describedby="product-short-error"' : '' ?>><?= e($input['short_description']) ?></textarea>
							<?php if (isset($errors['short_description'])): ?>
								<span class="field__error" id="product-short-error" role="alert"><?= e($errors['short_description']) ?></span>
							<?php endif; ?>
						</div>

						<div class="field">
							<label class="field__label" for="product-description">Подробное описание</label>
							<textarea class="input" id="product-description" name="description" rows="6"><?= e($input['description']) ?></textarea>
						</div>
					</section>

					<section class="admin-panel" aria-labelledby="form-specs-heading">
						<h2 class="admin-panel__title" id="form-specs-heading">Outdoor-характеристики</h2>

						<div class="admin-field-grid admin-field-grid--three">
							<div class="field">
								<label class="field__label" for="spec-weight">Вес, г</label>
								<input class="input tabular-nums<?= isset($errors['weight_g']) ? ' input--error' : '' ?>"
									id="spec-weight" type="number" name="weight_g" min="1"
									value="<?= e($input['weight_g']) ?>"
									<?= isset($errors['weight_g']) ? 'aria-invalid="true" aria-describedby="spec-weight-error"' : '' ?>>
								<?php if (isset($errors['weight_g'])): ?>
									<span class="field__error" id="spec-weight-error" role="alert"><?= e($errors['weight_g']) ?></span>
								<?php endif; ?>
							</div>

							<div class="field">
								<label class="field__label" for="spec-volume">Объём, л</label>
								<input class="input tabular-nums<?= isset($errors['volume_l']) ? ' input--error' : '' ?>"
									id="spec-volume" type="number" name="volume_l" min="1"
									value="<?= e($input['volume_l']) ?>"
									<?= isset($errors['volume_l']) ? 'aria-invalid="true" aria-describedby="spec-volume-error"' : '' ?>>
								<?php if (isset($errors['volume_l'])): ?>
									<span class="field__error" id="spec-volume-error" role="alert"><?= e($errors['volume_l']) ?></span>
								<?php endif; ?>
							</div>

							<div class="field">
								<label class="field__label" for="spec-waterproof">Водозащита, мм</label>
								<input class="input tabular-nums<?= isset($errors['waterproof_mm']) ? ' input--error' : '' ?>"
									id="spec-waterproof" type="number" name="waterproof_mm" min="0"
									value="<?= e($input['waterproof_mm']) ?>"
									<?= isset($errors['waterproof_mm']) ? 'aria-invalid="true" aria-describedby="spec-waterproof-error"' : '' ?>>
								<?php if (isset($errors['waterproof_mm'])): ?>
									<span class="field__error" id="spec-waterproof-error" role="alert"><?= e($errors['waterproof_mm']) ?></span>
								<?php endif; ?>
							</div>
						</div>

						<div class="admin-field-grid">
							<div class="field">
								<label class="field__label" for="spec-material">Основной материал</label>
								<input class="input<?= isset($errors['material']) ? ' input--error' : '' ?>"
									id="spec-material" type="text" name="material" maxlength="160"
									value="<?= e($input['material']) ?>"
									placeholder="Например: Nylon Ripstop 420D"
									<?= isset($errors['material']) ? 'aria-invalid="true" aria-describedby="spec-material-error"' : '' ?>>
								<?php if (isset($errors['material'])): ?>
									<span class="field__error" id="spec-material-error" role="alert"><?= e($errors['material']) ?></span>
								<?php endif; ?>
							</div>

							<div class="field">
								<label class="field__label" for="spec-duration">Рекомендуемая длительность</label>
								<input class="input<?= isset($errors['duration_days']) ? ' input--error' : '' ?>"
									id="spec-duration" type="text" name="duration_days" maxlength="80"
									value="<?= e($input['duration_days']) ?>"
									placeholder="Например: 5–14 дней"
									<?= isset($errors['duration_days']) ? 'aria-invalid="true" aria-describedby="spec-duration-error"' : '' ?>>
								<?php if (isset($errors['duration_days'])): ?>
									<span class="field__error" id="spec-duration-error" role="alert"><?= e($errors['duration_days']) ?></span>
								<?php endif; ?>
							</div>
						</div>
					</section>

					<section class="admin-panel" aria-labelledby="form-variants-heading">
						<div class="admin-panel__head">
							<h2 class="admin-panel__title" id="form-variants-heading">Варианты товара</h2>
							<button class="btn btn--secondary btn--sm" type="button" data-variant-add>Добавить вариант</button>
						</div>
						<p class="text-small">Оставьте блок пустым, если у товара нет модификаций. Если есть активные варианты, базовая цена товара обновится по минимальной цене варианта.</p>

						<div class="admin-variant-list" data-variants-list>
							<?php foreach ($variantRows as $vIndex => $variant): ?>
								<?php $rowErr = $variantErrors[$vIndex] ?? []; ?>
								<div class="admin-variant-row<?= $rowErr !== [] ? ' admin-variant-row--error' : '' ?>" data-variant-row>
									<input type="hidden" name="variant_id[]" value="<?= e($variant['id']) ?>">

									<div class="admin-field-grid admin-field-grid--three">
										<div class="field">
											<label class="field__label" for="var-size-<?= (int)$vIndex ?>">Объём / Размер</label>
											<input class="input<?= isset($rowErr['size_label']) ? ' input--error' : '' ?>"
												id="var-size-<?= (int)$vIndex ?>" type="text" name="variant_size[]"
												value="<?= e($variant['size_label']) ?>" maxlength="64"
												placeholder="Например: 65 л или 42"
												<?= isset($rowErr['size_label']) ? 'aria-invalid="true" aria-describedby="var-size-err-' . (int)$vIndex . '"' : '' ?>>
											<?php if (isset($rowErr['size_label'])): ?>
												<span class="field__error" id="var-size-err-<?= (int)$vIndex ?>" role="alert"><?= e($rowErr['size_label']) ?></span>
											<?php endif; ?>
										</div>

										<div class="field">
											<label class="field__label" for="var-color-<?= (int)$vIndex ?>">Цвет</label>
											<input class="input<?= isset($rowErr['color_name']) ? ' input--error' : '' ?>"
												id="var-color-<?= (int)$vIndex ?>" type="text" name="variant_color[]"
												value="<?= e($variant['color_name']) ?>" maxlength="64"
												placeholder="Например: Тёмно-зелёный"
												<?= isset($rowErr['color_name']) ? 'aria-invalid="true" aria-describedby="var-color-err-' . (int)$vIndex . '"' : '' ?>>
											<?php if (isset($rowErr['color_name'])): ?>
												<span class="field__error" id="var-color-err-<?= (int)$vIndex ?>" role="alert"><?= e($rowErr['color_name']) ?></span>
											<?php endif; ?>
										</div>

										<div class="field">
											<label class="field__label" for="var-hex-<?= (int)$vIndex ?>">Цвет HEX</label>
											<input class="input input--mono<?= isset($rowErr['color_hex']) ? ' input--error' : '' ?>"
												id="var-hex-<?= (int)$vIndex ?>" type="text" name="variant_color_hex[]"
												value="<?= e($variant['color_hex']) ?>" maxlength="7"
												placeholder="#2F4838"
												<?= isset($rowErr['color_hex']) ? 'aria-invalid="true" aria-describedby="var-hex-err-' . (int)$vIndex . '"' : '' ?>>
											<?php if (isset($rowErr['color_hex'])): ?>
												<span class="field__error" id="var-hex-err-<?= (int)$vIndex ?>" role="alert"><?= e($rowErr['color_hex']) ?></span>
											<?php endif; ?>
										</div>
									</div>

									<div class="admin-field-grid admin-field-grid--three">
										<div class="field">
											<label class="field__label" for="var-sku-<?= (int)$vIndex ?>">Артикул</label>
											<input class="input input--mono<?= isset($rowErr['sku']) ? ' input--error' : '' ?>"
												id="var-sku-<?= (int)$vIndex ?>" type="text" name="variant_sku[]"
												value="<?= e($variant['sku']) ?>" maxlength="64"
												placeholder="NW-TRV65-65-GR"
												<?= isset($rowErr['sku']) ? 'aria-invalid="true" aria-describedby="var-sku-err-' . (int)$vIndex . '"' : '' ?>>
											<?php if (isset($rowErr['sku'])): ?>
												<span class="field__error" id="var-sku-err-<?= (int)$vIndex ?>" role="alert"><?= e($rowErr['sku']) ?></span>
											<?php endif; ?>
										</div>

										<div class="field">
											<label class="field__label" for="var-price-<?= (int)$vIndex ?>">Цена, ₽</label>
											<input class="input tabular-nums<?= isset($rowErr['price']) ? ' input--error' : '' ?>"
												id="var-price-<?= (int)$vIndex ?>" type="number" name="variant_price[]"
												value="<?= e($variant['price']) ?>" min="1"
												<?= isset($rowErr['price']) ? 'aria-invalid="true" aria-describedby="var-price-err-' . (int)$vIndex . '"' : '' ?>>
											<?php if (isset($rowErr['price'])): ?>
												<span class="field__error" id="var-price-err-<?= (int)$vIndex ?>" role="alert"><?= e($rowErr['price']) ?></span>
											<?php endif; ?>
										</div>

										<div class="field">
											<label class="field__label" for="var-old-price-<?= (int)$vIndex ?>">Старая цена, ₽</label>
											<input class="input tabular-nums<?= isset($rowErr['old_price']) ? ' input--error' : '' ?>"
												id="var-old-price-<?= (int)$vIndex ?>" type="number" name="variant_old_price[]"
												value="<?= e($variant['old_price']) ?>" min="1"
												<?= isset($rowErr['old_price']) ? 'aria-invalid="true" aria-describedby="var-old-price-err-' . (int)$vIndex . '"' : '' ?>>
											<?php if (isset($rowErr['old_price'])): ?>
												<span class="field__error" id="var-old-price-err-<?= (int)$vIndex ?>" role="alert"><?= e($rowErr['old_price']) ?></span>
											<?php endif; ?>
										</div>
									</div>

									<div class="admin-field-grid admin-field-grid--three">
										<div class="field">
											<label class="field__label" for="var-weight-<?= (int)$vIndex ?>">Вес, г</label>
											<input class="input tabular-nums<?= isset($rowErr['weight_g']) ? ' input--error' : '' ?>"
												id="var-weight-<?= (int)$vIndex ?>" type="number" name="variant_weight[]"
												value="<?= e($variant['weight_g']) ?>" min="1"
												<?= isset($rowErr['weight_g']) ? 'aria-invalid="true" aria-describedby="var-weight-err-' . (int)$vIndex . '"' : '' ?>>
											<?php if (isset($rowErr['weight_g'])): ?>
												<span class="field__error" id="var-weight-err-<?= (int)$vIndex ?>" role="alert"><?= e($rowErr['weight_g']) ?></span>
											<?php endif; ?>
										</div>

										<div class="field">
											<label class="field__label" for="var-volume-<?= (int)$vIndex ?>">Объём, л</label>
											<input class="input tabular-nums<?= isset($rowErr['volume_l']) ? ' input--error' : '' ?>"
												id="var-volume-<?= (int)$vIndex ?>" type="number" name="variant_volume[]"
												value="<?= e($variant['volume_l']) ?>" min="1"
												<?= isset($rowErr['volume_l']) ? 'aria-invalid="true" aria-describedby="var-volume-err-' . (int)$vIndex . '"' : '' ?>>
											<?php if (isset($rowErr['volume_l'])): ?>
												<span class="field__error" id="var-volume-err-<?= (int)$vIndex ?>" role="alert"><?= e($rowErr['volume_l']) ?></span>
											<?php endif; ?>
										</div>

										<div class="field">
											<label class="field__label" for="var-active-<?= (int)$vIndex ?>">Статус</label>
											<span class="select">
												<select class="input<?= isset($rowErr['is_active']) ? ' input--error' : '' ?>"
													id="var-active-<?= (int)$vIndex ?>" name="variant_active[]">
													<option value="1"<?= (string)$variant['is_active'] === '1' ? ' selected' : '' ?>>Активен</option>
													<option value="0"<?= (string)$variant['is_active'] === '0' ? ' selected' : '' ?>>Отключён</option>
												</select>
											</span>
											<?php if (isset($rowErr['is_active'])): ?>
												<span class="field__error" role="alert"><?= e($rowErr['is_active']) ?></span>
											<?php endif; ?>
										</div>
									</div>

									<div class="admin-variant-row__footer">
										<button class="btn btn--danger btn--sm" type="button" data-variant-remove>Удалить</button>
									</div>
								</div>
							<?php endforeach; ?>
						</div>

						<template id="variant-row-template">
							<div class="admin-variant-row" data-variant-row>
								<input type="hidden" name="variant_id[]" value="">

								<div class="admin-field-grid admin-field-grid--three">
									<div class="field">
										<label class="field__label" data-var-label="size">Объём / Размер</label>
										<input class="input" data-var-input="size" type="text" name="variant_size[]" maxlength="64" placeholder="Например: 65 л или 42">
									</div>

									<div class="field">
										<label class="field__label" data-var-label="color">Цвет</label>
										<input class="input" data-var-input="color" type="text" name="variant_color[]" maxlength="64" placeholder="Например: Тёмно-зелёный">
									</div>

									<div class="field">
										<label class="field__label" data-var-label="hex">Цвет HEX</label>
										<input class="input input--mono" data-var-input="hex" type="text" name="variant_color_hex[]" maxlength="7" placeholder="#2F4838">
									</div>
								</div>

								<div class="admin-field-grid admin-field-grid--three">
									<div class="field">
										<label class="field__label" data-var-label="sku">Артикул</label>
										<input class="input input--mono" data-var-input="sku" type="text" name="variant_sku[]" maxlength="64" placeholder="NW-TRV65-65-GR">
									</div>

									<div class="field">
										<label class="field__label" data-var-label="price">Цена, ₽</label>
										<input class="input tabular-nums" data-var-input="price" type="number" name="variant_price[]" min="1">
									</div>

									<div class="field">
										<label class="field__label" data-var-label="old_price">Старая цена, ₽</label>
										<input class="input tabular-nums" data-var-input="old_price" type="number" name="variant_old_price[]" min="1">
									</div>
								</div>

								<div class="admin-field-grid admin-field-grid--three">
									<div class="field">
										<label class="field__label" data-var-label="weight">Вес, г</label>
										<input class="input tabular-nums" data-var-input="weight" type="number" name="variant_weight[]" min="1">
									</div>

									<div class="field">
										<label class="field__label" data-var-label="volume">Объём, л</label>
										<input class="input tabular-nums" data-var-input="volume" type="number" name="variant_volume[]" min="1">
									</div>

									<div class="field">
										<label class="field__label" data-var-label="active">Статус</label>
										<span class="select">
											<select class="input" data-var-input="active" name="variant_active[]">
												<option value="1" selected>Активен</option>
												<option value="0">Отключён</option>
											</select>
										</span>
									</div>
								</div>

								<div class="admin-variant-row__footer">
									<button class="btn btn--danger btn--sm" type="button" data-variant-remove>Удалить</button>
								</div>
							</div>
						</template>
					</section>

					<section class="admin-panel" aria-labelledby="form-gallery-heading">
						<h2 class="admin-panel__title" id="form-gallery-heading">Фотографии товара</h2>

						<?php if (!empty($images)): ?>
							<div class="admin-gallery-grid">
								<?php foreach ($images as $index => $img): ?>
									<div class="field">
										<div class="admin-gallery-thumb">
											<?php if ($img['thumb'] !== null): ?>
												<?php
												$image         = $img['thumb'];
												$imageAlt      = $product['name'] . ' — фото ' . ($index + 1);
												$imageClass    = 'admin-gallery-thumb__img';
												$imageSizes    = '160px';
												$imagePriority = false;
												include ROOT . 'templates/components/responsive-image.tpl';
												?>
											<?php endif; ?>
											<?php if ($index === 0): ?>
												<span class="badge badge--hit badge--sm admin-gallery-thumb__badge">Обложка</span>
											<?php endif; ?>
										</div>
										<button class="btn btn--danger btn--sm btn--full" type="submit" form="delete-image-<?= (int)$img['id'] ?>">
											Удалить
										</button>
									</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>

						<div class="field">
							<label class="file-dropzone" for="product-photos-upload">
								<input class="sr-only" id="product-photos-upload" type="file" name="photos[]"
									accept="image/jpeg,image/png,image/webp" multiple
									<?= isset($errors['photos']) ? 'aria-invalid="true" aria-describedby="product-photos-error"' : '' ?>>
								<svg class="file-dropzone__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false">
									<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"></path>
								</svg>
								<span class="file-dropzone__title">Выберите фотографии товара</span>
								<span class="file-dropzone__hint">JPG, PNG, WebP от 400×300 px — сохраняются в WebP (1x и 2x). Первое фото станет обложкой.</span>
							</label>
							<?php if (isset($errors['photos'])): ?>
								<span class="field__error" id="product-photos-error" role="alert"><?= e($errors['photos']) ?></span>
							<?php elseif ($photosNotice !== ''): ?>
								<span class="field__hint"><?= e($photosNotice) ?></span>
							<?php endif; ?>
						</div>
					</section>

					<section class="admin-panel" aria-labelledby="form-related-heading">
						<h2 class="admin-panel__title" id="form-related-heading">С этим товаром берут</h2>
						<p class="text-small">До <?= (int)RELATED_PRODUCTS_LIMIT ?> товаров. Покупатель видит <?= (int)RELATED_PRODUCTS_SHOWN ?>: если отмечено меньше, остальные сайт подберёт сам по назначению и сезону.</p>

						<fieldset class="admin-picker<?= isset($errors['related_ids']) ? ' admin-picker--error' : '' ?>"
							<?= isset($errors['related_ids']) ? 'aria-describedby="product-related-error"' : '' ?>>
							<legend class="sr-only">Сопутствующие товары</legend>
							<?php if (empty($relatedGroups)): ?>
								<p class="text-small">В каталоге пока нет других товаров.</p>
							<?php endif; ?>
							<?php foreach ($relatedGroups as $groupName => $groupProducts): ?>
								<div class="admin-picker__group">
									<p class="admin-picker__group-title"><?= e($groupName) ?></p>
									<?php foreach ($groupProducts as $pickProduct): ?>
										<label class="control admin-picker__item">
											<input class="control__input" type="checkbox" name="related_ids[]"
												value="<?= (int)$pickProduct['id'] ?>"<?= in_array((int)$pickProduct['id'], $input['related_ids'], true) ? ' checked' : '' ?>>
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
						<?php if (isset($errors['related_ids'])): ?>
							<span class="field__error" id="product-related-error" role="alert"><?= e($errors['related_ids']) ?></span>
						<?php endif; ?>
					</section>
				</div>

				<div class="admin-form-col">
					<section class="admin-panel" aria-labelledby="form-publish-heading">
						<h2 class="admin-panel__title" id="form-publish-heading">Публикация и цена</h2>

						<div class="field">
							<label class="field__label" for="product-status">Статус в каталоге</label>
							<span class="select">
								<select class="input<?= isset($errors['is_published']) ? ' input--error' : '' ?>"
									id="product-status" name="is_published"
									<?= isset($errors['is_published']) ? 'aria-invalid="true" aria-describedby="product-status-error"' : '' ?>>
									<option value="1"<?= (string)$input['is_published'] === '1' ? ' selected' : '' ?>>Опубликован на витрине</option>
									<option value="0"<?= (string)$input['is_published'] === '0' ? ' selected' : '' ?>>Черновик</option>
								</select>
							</span>
							<?php if (isset($errors['is_published'])): ?>
								<span class="field__error" id="product-status-error" role="alert"><?= e($errors['is_published']) ?></span>
							<?php endif; ?>
						</div>

						<div class="admin-field-grid">
							<div class="field">
								<label class="field__label" for="product-price">Цена, ₽</label>
								<input class="input tabular-nums<?= isset($errors['price']) ? ' input--error' : '' ?>"
									id="product-price" type="number" name="price" min="1" required
									value="<?= e($input['price']) ?>"
									<?php
									$priceDescribedBy = [];
									if (isset($errors['price'])) {
										$priceDescribedBy[] = 'product-price-error';
									}
									if ($hasActiveVariants) {
										$priceDescribedBy[] = 'product-price-hint';
									}
									?>
									<?= isset($errors['price']) ? 'aria-invalid="true"' : '' ?>
									<?= $priceDescribedBy !== [] ? 'aria-describedby="' . e(implode(' ', $priceDescribedBy)) . '"' : '' ?>>
								<?php if ($hasActiveVariants): ?>
									<span class="field__hint" id="product-price-hint">Считается по вариантам (минимальная активная цена).</span>
								<?php endif; ?>
								<?php if (isset($errors['price'])): ?>
									<span class="field__error" id="product-price-error" role="alert"><?= e($errors['price']) ?></span>
								<?php endif; ?>
							</div>

							<div class="field">
								<label class="field__label" for="product-old-price">Старая цена, ₽</label>
								<input class="input tabular-nums<?= isset($errors['old_price']) ? ' input--error' : '' ?>"
									id="product-old-price" type="number" name="old_price" min="1"
									value="<?= e($input['old_price']) ?>"
									<?= isset($errors['old_price']) ? 'aria-invalid="true" aria-describedby="product-old-price-error"' : '' ?>>
								<?php if (isset($errors['old_price'])): ?>
									<span class="field__error" id="product-old-price-error" role="alert"><?= e($errors['old_price']) ?></span>
								<?php endif; ?>
							</div>
						</div>

						<div class="field">
							<label class="toggle" for="product-featured">
								<input class="toggle__input" id="product-featured" type="checkbox" name="is_featured" value="1"<?= (string)$input['is_featured'] === '1' ? ' checked' : '' ?>>
								<span>Хит продаж (показывать на главной)</span>
							</label>
							<?php if (isset($errors['is_featured'])): ?>
								<span class="field__error" id="product-featured-error" role="alert"><?= e($errors['is_featured']) ?></span>
							<?php endif; ?>
						</div>
					</section>

					<section class="admin-panel" aria-labelledby="form-attributes-heading">
						<h2 class="admin-panel__title" id="form-attributes-heading">Сезонность и назначение</h2>
						<p class="text-small">Используются в фильтрах каталога и планировщике экипировки.</p>

						<fieldset class="planner-form__fieldset">
							<legend class="planner-form__legend">Сезонность</legend>
							<div class="admin-check-grid">
								<?php foreach ($seasonsList as $seasonKey => $seasonLabel): ?>
									<label class="control">
										<input class="control__input" type="checkbox" name="season[]" value="<?= e($seasonKey) ?>"<?= in_array($seasonKey, $input['seasons'], true) ? ' checked' : '' ?>>
										<span><?= e($seasonLabel) ?></span>
									</label>
								<?php endforeach; ?>
							</div>
							<?php if (isset($errors['seasons'])): ?>
								<span class="field__error" role="alert"><?= e($errors['seasons']) ?></span>
							<?php endif; ?>
						</fieldset>

						<fieldset class="planner-form__fieldset">
							<legend class="planner-form__legend">Назначение</legend>
							<div class="admin-check-grid">
								<?php foreach ($purposesList as $purposeKey => $purposeLabel): ?>
									<label class="control">
										<input class="control__input" type="checkbox" name="purpose[]" value="<?= e($purposeKey) ?>"<?= in_array($purposeKey, $input['purposes'], true) ? ' checked' : '' ?>>
										<span><?= e($purposeLabel) ?></span>
									</label>
								<?php endforeach; ?>
							</div>
							<?php if (isset($errors['purposes'])): ?>
								<span class="field__error" role="alert"><?= e($errors['purposes']) ?></span>
							<?php endif; ?>
						</fieldset>
					</section>
				</div>
			</div>
		</form>

		<?php if ($isEdit && !empty($images)): ?>
			<?php foreach ($images as $img): ?>
				<form id="delete-image-<?= (int)$img['id'] ?>" method="post"
					action="<?= HOST ?>admin/products/<?= (int)$product['id'] ?>/images/<?= (int)$img['id'] ?>/delete"
					data-confirm="Удалить эту фотографию товара?">
					<?= csrfField() ?>
				</form>
			<?php endforeach; ?>
		<?php endif; ?>
	</main>

	<?php include ROOT . 'templates/admin/partials/footer.tpl'; ?>
</body>

</html>
