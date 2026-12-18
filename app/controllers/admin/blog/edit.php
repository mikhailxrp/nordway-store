<?php

/*
Редактирование статьи журнала. $postId уже проверен под-роутером
через requireNumericId().

Обложка: новый файл заменяет старую, галочка cover_remove убирает её.
Старые версии удаляются с диска только после того, как запись сохранена.
Товары статьи сохраняются вместе со статьёй одной транзакцией.
*/

require_once ROOT . 'config/journal.php';
require ROOT . 'app/models/posts.php';
require_once ROOT . 'app/models/kits.php';
require ROOT . 'app/validators/PostValidator.php';
require_once ROOT . 'app/validators/ImageValidator.php';
require_once ROOT . 'app/services/images.php';

$post = getPostById($postId);
requireFound($post);

$allKits     = getAllKits();
$errors      = [];
$coverNotice = '';
$input       = [
    'title'       => (string)$post['title'],
    'slug'        => (string)$post['slug'],
    'excerpt'     => (string)$post['excerpt'],
    'content'     => (string)$post['content'],
    'status'      => (string)$post['status'],
    'rubric'      => (string)$post['rubric'],
    'trip_type'   => (string)$post['trip_type'],
    'kit_id'      => isset($post['kit_id']) && (int)$post['kit_id'] > 0 ? (int)$post['kit_id'] : null,
    'position'    => (int)$post['position'],
    'product_ids' => getPostProductIds($postId),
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
    $removeCover = isset($_POST['cover_remove']);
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
        // Slug при правке заголовка не пересчитывается — только если
        // его изменили в форме вручную.
        $slugBase = $input['slug'] !== '' ? $input['slug'] : (string)$post['slug'];

        updatePost($postId, [
            'title'     => $input['title'],
            'slug'      => makeUniquePostSlug($slugBase, $postId),
            'excerpt'   => $input['excerpt'],
            'content'   => $input['content'],
            'status'    => $input['status'],
            'rubric'    => $input['rubric'],
            'trip_type' => $input['trip_type'],
            'kit_id'    => $input['kit_id'],
            'position'  => $input['position'],
        ], $input['product_ids']);

        $oldCoverId = (int)($post['cover_file_id'] ?? 0);

        if ($coverFileId > 0 || $removeCover) {
            setPostCover($postId, $coverFileId > 0 ? $coverFileId : null);

            if ($oldCoverId > 0) {
                deleteStoredImage($oldCoverId);
            }
        }

        setFlash('success', 'Статья сохранена');
        redirectTo('admin/blog/' . $postId . '/edit');
    }

    // Браузер не возвращает выбранный файл в форму после отправки.
    if ($hasCover && !isset($errors['cover'])) {
        $coverNotice = 'Исправьте ошибки и выберите обложку ещё раз.';
    }
}

renderTemplate('admin/pages/blog/form.tpl', [
    'post'          => $post,
    'input'         => $input,
    'errors'        => $errors,
    'cover'         => getImageVariant($post['cover_variants'], 'card'),
    'coverNotice'   => $coverNotice,
    'rubrics'       => POST_RUBRICS,
    'tripTypes'     => PRODUCT_PURPOSES,
    'kits'          => $allKits,
    'productGroups' => getProductsForPostPicker(),
    'success'       => getFlash('success'),
]);
