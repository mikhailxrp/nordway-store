<?php

require_once ROOT . 'app/models/categories.php';
require_once ROOT . 'app/validators/CategoryValidator.php';
require_once ROOT . 'app/validators/ImageValidator.php';
require_once ROOT . 'app/services/images.php';

$errors      = [];
$coverNotice = '';
$input       = [
    'name'        => '',
    'slug'        => '',
    'description' => '',
    'sort_order'  => '0',
];

if (isPostTooLarge()) {
    $errors['cover'] = 'Файл слишком большой: не больше ' . formatFileSize(IMAGE_MAX_UPLOAD_BYTES);
} elseif (isPost()) {
    if (!verifyCsrfToken($_POST['_csrf'] ?? '')) {
        abort404();
    }

    $input = [
        'name'        => trim((string)($_POST['name'] ?? '')),
        'slug'        => mb_strtolower(trim((string)($_POST['slug'] ?? ''))),
        'description' => postText('description'),
        'sort_order'  => trim((string)($_POST['sort_order'] ?? '0')),
    ];

    $coverUpload = $_FILES['cover'] ?? [];
    $hasCover    = !isImageUploadEmpty($coverUpload);
    $isSlugTaken = $input['slug'] !== '' && isCategorySlugTaken($input['slug']);
    $errors      = validateCategoryData($input, $isSlugTaken);

    if ($hasCover) {
        $coverErrors = validateImageUpload($coverUpload, 'category_cover');

        if (!empty($coverErrors)) {
            $errors['cover'] = $coverErrors['file'];
        }
    }

    $coverFileId = 0;

    if (empty($errors) && $hasCover) {
        $coverFileId = storeUploadedImage($coverUpload, 'category_cover', currentUserId());

        if ($coverFileId === 0) {
            $errors['cover'] = 'Не удалось обработать изображение, попробуйте другой файл';
        }
    }

    if (empty($errors)) {
        $slug = $input['slug'] !== ''
            ? $input['slug']
            : makeUniqueCategorySlug(generateCategorySlug($input['name']));

        createCategory([
            'name'          => $input['name'],
            'slug'          => $slug,
            'description'   => $input['description'],
            'sort_order'    => $input['sort_order'] === '' ? 0 : (int)$input['sort_order'],
            'image_file_id' => $coverFileId > 0 ? $coverFileId : null,
        ]);

        setFlash('success', 'Категория создана');
        redirectTo('admin/categories');
    }

    if ($hasCover && !isset($errors['cover'])) {
        $coverNotice = 'Исправьте ошибки и выберите обложку ещё раз.';
    }
}

renderTemplate('admin/pages/categories/form.tpl', [
    'category'    => null,
    'input'       => $input,
    'errors'      => $errors,
    'cover'       => null,
    'coverNotice' => $coverNotice,
]);
