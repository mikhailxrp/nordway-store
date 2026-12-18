<?php

/*
Создание готового комплекта экипировки.
Обложка необязательна и обрабатывается, только когда все поля прошли валидацию.
*/

require_once ROOT . 'config/kits.php';
require_once ROOT . 'app/models/kits.php';
require ROOT . 'app/validators/KitValidator.php';
require_once ROOT . 'app/validators/ImageValidator.php';
require_once ROOT . 'app/services/images.php';

$errors      = [];
$coverNotice = '';
$input       = [
    'title'       => '',
    'slug'        => '',
    'badge'       => '',
    'description' => '',
    'trip_type'   => PLANNER_DEFAULT_TRIP_TYPE,
    'season'      => PLANNER_DEFAULT_SEASON,
    'experience'  => PLANNER_DEFAULT_EXPERIENCE,
    'duration'    => PLANNER_DURATION_DEFAULT,
    'people'      => PLANNER_DEFAULT_PEOPLE,
    'budget'      => PLANNER_BUDGET_DEFAULT,
    'status'      => 'draft',
    'sort_order'  => 0,
    'product_ids' => [],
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
        $slugBase = $input['slug'] !== '' ? $input['slug'] : generateKitSlug($input['title']);

        $newKitId = createKit([
            'title'       => $input['title'],
            'slug'        => makeUniqueKitSlug($slugBase),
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

        if ($coverFileId > 0) {
            setKitCover($newKitId, $coverFileId);
        }

        setFlash('success', 'Комплект «' . $input['title'] . '» создан');
        redirectTo('admin/kits');
    }

    if ($hasCover && !isset($errors['cover'])) {
        $coverNotice = 'Исправьте ошибки и выберите обложку ещё раз.';
    }
}

renderTemplate('admin/pages/kits/form.tpl', [
    'kit'           => null,
    'input'         => $input,
    'errors'        => $errors,
    'cover'         => null,
    'coverNotice'   => $coverNotice,
    'tripTypes'     => PRODUCT_PURPOSES,
    'seasons'       => PRODUCT_SEASONS,
    'experiences'   => PLANNER_EXPERIENCE,
    'peopleOptions' => PLANNER_PEOPLE,
    'productGroups' => getProductsForKitPicker(),
]);
