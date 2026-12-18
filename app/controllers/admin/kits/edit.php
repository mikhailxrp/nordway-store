<?php

/*
Редактирование готового комплекта. $kitId уже проверен под-роутером.
*/

require_once ROOT . 'config/kits.php';
require_once ROOT . 'app/models/kits.php';
require ROOT . 'app/validators/KitValidator.php';
require_once ROOT . 'app/validators/ImageValidator.php';
require_once ROOT . 'app/services/images.php';

$kit = getKitById($kitId);
requireFound($kit);

$errors      = [];
$coverNotice = '';
$input       = [
    'title'       => (string)$kit['title'],
    'slug'        => (string)$kit['slug'],
    'badge'       => (string)$kit['badge'],
    'description' => (string)$kit['description'],
    'trip_type'   => (string)$kit['trip_type'],
    'season'      => (string)$kit['season'],
    'experience'  => (string)$kit['experience'],
    'duration'    => (int)$kit['duration'],
    'people'      => (string)$kit['people'],
    'budget'      => (int)$kit['budget'],
    'status'      => (string)$kit['status'],
    'sort_order'  => (int)$kit['sort_order'],
    'product_ids' => getKitProductIds($kitId),
];

if (isPostTooLarge()) {
    $errors['cover'] = 'Файл слишком большой: не больше ' . formatFileSize(IMAGE_MAX_UPLOAD_BYTES);
} elseif (isPost()) {
    if (!verifyCsrfToken($_POST['_csrf'] ?? '')) {
        abort404();
    }

    $rawProductIds = isset($_POST['product_ids']) && is_array($_POST['product_ids']) ? $_POST['product_ids'] : [];

    $input = [
        'title'       => trim((string)($_POST['title'] ?? '')),
        'slug'        => trim((string)($_POST['slug'] ?? '')),
        'badge'       => trim((string)($_POST['badge'] ?? '')),
        'description' => postText('description'),
        'trip_type'   => trim((string)($_POST['trip_type'] ?? '')),
        'season'      => trim((string)($_POST['season'] ?? '')),
        'experience'  => trim((string)($_POST['experience'] ?? '')),
        'duration'    => (int)($_POST['duration'] ?? 0),
        'people'      => trim((string)($_POST['people'] ?? '')),
        'budget'      => (int)($_POST['budget'] ?? 0),
        'status'      => trim((string)($_POST['status'] ?? 'draft')),
        'sort_order'  => (int)($_POST['sort_order'] ?? 0),
        'product_ids' => array_map('intval', $rawProductIds),
    ];

    $coverUpload = $_FILES['cover'] ?? [];
    $hasCover    = !isImageUploadEmpty($coverUpload);
    $removeCover = isset($_POST['cover_remove']);
    $errors      = validateKitData($input + ['known_product_ids' => filterExistingKitProductIds($input['product_ids'])]);

    if ($hasCover) {
        $coverErrors = validateImageUpload($coverUpload, 'kit_cover');

        if (!empty($coverErrors)) {
            $errors['cover'] = $coverErrors['file'];
        }
    }

    $coverFileId = 0;

    if (empty($errors) && $hasCover) {
        $coverFileId = storeUploadedImage($coverUpload, 'kit_cover', currentUserId());

        if ($coverFileId === 0) {
            $errors['cover'] = 'Не удалось обработать изображение, попробуйте другой файл';
        }
    }

    if (empty($errors)) {
        $slugBase = $input['slug'] !== '' ? $input['slug'] : (string)$kit['slug'];

        updateKit($kitId, [
            'title'       => $input['title'],
            'slug'        => makeUniqueKitSlug($slugBase, $kitId),
            'badge'       => $input['badge'],
            'description' => $input['description'],
            'trip_type'   => $input['trip_type'],
            'season'      => $input['season'],
            'experience'  => $input['experience'],
            'duration'    => $input['duration'],
            'people'      => $input['people'],
            'budget'      => $input['budget'],
            'status'      => $input['status'],
            'sort_order'  => $input['sort_order'],
        ], $input['product_ids']);

        $oldCoverId = (int)($kit['image_file_id'] ?? 0);

        if ($coverFileId > 0 || $removeCover) {
            setKitCover($kitId, $coverFileId > 0 ? $coverFileId : null);

            if ($oldCoverId > 0) {
                deleteStoredImage($oldCoverId);
            }
        }

        setFlash('success', 'Комплект сохранён');
        redirectTo('admin/kits/' . $kitId . '/edit');
    }

    if ($hasCover && !isset($errors['cover'])) {
        $coverNotice = 'Исправьте ошибки и выберите обложку ещё раз.';
    }
}

$isAvailable = $kit['status'] === 'published' && getKitPublishedProducts($kitId) !== [];

renderTemplate('admin/pages/kits/form.tpl', [
    'kit'           => $kit,
    'isAvailable'   => $isAvailable,
    'input'         => $input,
    'errors'        => $errors,
    'cover'         => getImageVariant($kit['cover_variants'], 'card'),
    'coverNotice'   => $coverNotice,
    'tripTypes'     => PRODUCT_PURPOSES,
    'seasons'       => PRODUCT_SEASONS,
    'experiences'   => PLANNER_EXPERIENCE,
    'peopleOptions' => PLANNER_PEOPLE,
    'productGroups' => getProductsForKitPicker(),
    'success'       => getFlash('success'),
]);
