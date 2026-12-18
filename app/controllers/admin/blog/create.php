<?php

/*
Создание статьи журнала.

1. $input собирается из $_POST — строки через trim(), числа через (int),
   многострочные поля через postText() (trim + переносы к \n).
2. CSRF-токен проверяется до любой записи.
3. Валидация — validatePostData(); какие товары существуют, валидатору
   сообщает контроллер (валидатор в базу не ходит).
4. Успех → flash → redirectTo('admin/blog') (PRG).

Обложка необязательна. Файл обрабатывается, только когда все поля
прошли проверку, — иначе на диске оставались бы картинки без записи.
*/

require_once ROOT . 'config/journal.php';
require ROOT . 'app/models/posts.php';
require_once ROOT . 'app/models/kits.php';
require ROOT . 'app/validators/PostValidator.php';
require_once ROOT . 'app/validators/ImageValidator.php';
require_once ROOT . 'app/services/images.php';

$allKits     = getAllKits();
$errors      = [];
$coverNotice = '';
$input       = [
    'title'       => '',
    'slug'        => '',
    'excerpt'     => '',
    'content'     => '',
    'status'      => 'draft',
    'rubric'      => 'tips',
    'trip_type'   => '',
    'kit_id'      => null,
    'position'    => 1,
    'product_ids' => [],
];

if (isPostTooLarge()) {
    $errors['cover'] = 'Файл слишком большой: не больше ' . formatFileSize(IMAGE_MAX_UPLOAD_BYTES);
} elseif (isPost()) {
    if (!verifyCsrfToken($_POST['_csrf'] ?? '')) {
        abort404();
    }

    $rawProductIds = isset($_POST['product_ids']) && is_array($_POST['product_ids']) ? $_POST['product_ids'] : [];
    $rawKitId      = trim((string)($_POST['kit_id'] ?? ''));

    $input = [
        'title'       => trim((string)($_POST['title'] ?? '')),
        'slug'        => trim((string)($_POST['slug'] ?? '')),
        'excerpt'     => postText('excerpt'),
        'content'     => postText('content'),
        'status'      => trim((string)($_POST['status'] ?? 'draft')),
        'rubric'      => trim((string)($_POST['rubric'] ?? '')),
        'trip_type'   => trim((string)($_POST['trip_type'] ?? '')),
        'kit_id'      => $rawKitId !== '' ? (int)$rawKitId : null,
        'position'    => (int)($_POST['position'] ?? 1),
        'product_ids' => array_map('intval', $rawProductIds),
    ];

    $coverUpload = $_FILES['cover'] ?? [];
    $hasCover    = !isImageUploadEmpty($coverUpload);
    $errors      = validatePostData($input + [
        'known_product_ids' => filterExistingProductIds($input['product_ids']),
        'known_kit_ids'     => array_map('intval', array_column($allKits, 'id')),
    ]);

    if ($hasCover) {
        $coverErrors = validateImageUpload($coverUpload, 'post_cover');

        if (!empty($coverErrors)) {
            $errors['cover'] = $coverErrors['file'];
        }
    }

    $coverFileId = 0;

    if (empty($errors) && $hasCover) {
        $coverFileId = storeUploadedImage($coverUpload, 'post_cover', currentUserId());

        if ($coverFileId === 0) {
            $errors['cover'] = 'Не удалось обработать изображение, попробуйте другой файл';
        }
    }

    if (empty($errors)) {
        $slugBase = $input['slug'] !== '' ? $input['slug'] : generatePostSlug($input['title']);

        $newPostId = createPost([
            'title'     => $input['title'],
            'slug'      => makeUniquePostSlug($slugBase),
            'excerpt'   => $input['excerpt'],
            'content'   => $input['content'],
            'status'    => $input['status'],
            'rubric'    => $input['rubric'],
            'trip_type' => $input['trip_type'],
            'kit_id'    => $input['kit_id'],
            'position'  => $input['position'],
        ], $input['product_ids']);

        if ($coverFileId > 0) {
            setPostCover($newPostId, $coverFileId);
        }

        setFlash('success', 'Статья «' . $input['title'] . '» создана');
        redirectTo('admin/blog');
    }

    // Браузер не возвращает выбранный файл в форму после отправки.
    if ($hasCover && !isset($errors['cover'])) {
        $coverNotice = 'Исправьте ошибки и выберите обложку ещё раз.';
    }
}

renderTemplate('admin/pages/blog/form.tpl', [
    'post'          => null,
    'input'         => $input,
    'errors'        => $errors,
    'cover'         => null,
    'coverNotice'   => $coverNotice,
    'rubrics'       => POST_RUBRICS,
    'tripTypes'     => PRODUCT_PURPOSES,
    'kits'          => $allKits,
    'productGroups' => getProductsForPostPicker(),
]);
