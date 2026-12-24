<?php

require_once ROOT . 'config/catalog.php';
require_once ROOT . 'app/models/categories.php';
require_once ROOT . 'app/models/products.php';
require_once ROOT . 'app/models/product-variants.php';
require_once ROOT . 'app/validators/ProductValidator.php';
require_once ROOT . 'app/validators/ProductVariantValidator.php';
require_once ROOT . 'app/validators/ImageValidator.php';
require_once ROOT . 'app/services/images.php';
require_once ROOT . 'app/services/related-products.php';

$product = getProductById($productId);
requireFound($product);

$categories        = getAllCategories();
$errors            = [];
$variantErrors     = [];
$existingVariants  = getProductVariants($productId);
$variantRows       = array_map(
    static fn (array $v): array => [
        'id'         => (string)$v['id'],
        'size_label' => (string)$v['size_label'],
        'color_name' => (string)$v['color_name'],
        'color_hex'  => (string)$v['color_hex'],
        'sku'        => (string)$v['sku'],
        'price'      => (string)$v['price'],
        'old_price'  => $v['old_price'] !== null ? (string)$v['old_price'] : '',
        'weight_g'   => $v['weight_g'] !== null ? (string)$v['weight_g'] : '',
        'volume_l'   => $v['volume_l'] !== null ? (string)$v['volume_l'] : '',
        'is_active'  => (string)$v['is_active'],
    ],
    $existingVariants
);
$hasActiveVariants = false;
foreach ($existingVariants as $existingVariant) {
    if ((int)$existingVariant['is_active'] === 1) {
        $hasActiveVariants = true;
        break;
    }
}
$photosNotice = '';
$input        = [
    'name'              => (string)$product['name'],
    'slug'              => (string)$product['slug'],
    'sku'               => (string)$product['sku'],
    'category_id'       => (string)$product['category_id'],
    'short_description' => (string)$product['short_description'],
    'description'       => (string)$product['description'],
    'price'             => (string)$product['price'],
    'old_price'         => $product['old_price'] !== null ? (string)$product['old_price'] : '',
    'weight_g'          => $product['weight_g'] !== null ? (string)$product['weight_g'] : '',
    'volume_l'          => $product['volume_l'] !== null ? (string)$product['volume_l'] : '',
    'material'          => (string)$product['material'],
    'waterproof_mm'     => $product['waterproof_mm'] !== null ? (string)$product['waterproof_mm'] : '',
    'duration_days'     => (string)$product['duration_days'],
    'is_published'      => (string)$product['is_published'],
    'is_featured'       => (string)$product['is_featured'],
    'seasons'           => getProductSeasons($productId),
    'purposes'          => getProductPurposes($productId),
    'related_ids'       => getRelatedProductIds($productId),
];

if (isPostTooLarge()) {
    $errors['photos'] = 'Файлы слишком большие: максимум ' . formatFileSize(IMAGE_MAX_UPLOAD_BYTES) . ' на файл';
} elseif (isPost()) {
    if (!verifyCsrfToken($_POST['_csrf'] ?? '')) {
        abort404();
    }

    $rawSeasons  = $_POST['season'] ?? [];
    $rawPurposes = $_POST['purpose'] ?? [];

    $seasonsInput = is_array($rawSeasons)
        ? array_values(array_unique(array_map(static fn ($v): string => is_scalar($v) ? trim((string)$v) : '__invalid__', $rawSeasons)))
        : ['__invalid__'];

    $purposesInput = is_array($rawPurposes)
        ? array_values(array_unique(array_map(static fn ($v): string => is_scalar($v) ? trim((string)$v) : '__invalid__', $rawPurposes)))
        : ['__invalid__'];

    $input = [
        'name'              => trim((string)($_POST['name'] ?? '')),
        'slug'              => mb_strtolower(trim((string)($_POST['slug'] ?? ''))),
        'sku'               => trim((string)($_POST['sku'] ?? '')),
        'category_id'       => trim((string)($_POST['category_id'] ?? '')),
        'short_description' => postText('short_description'),
        'description'       => postText('description'),
        'price'             => trim((string)($_POST['price'] ?? '')),
        'old_price'         => trim((string)($_POST['old_price'] ?? '')),
        'weight_g'          => trim((string)($_POST['weight_g'] ?? '')),
        'volume_l'          => trim((string)($_POST['volume_l'] ?? '')),
        'material'          => trim((string)($_POST['material'] ?? '')),
        'waterproof_mm'     => trim((string)($_POST['waterproof_mm'] ?? '')),
        'duration_days'     => trim((string)($_POST['duration_days'] ?? '')),
        'is_published'      => trim((string)($_POST['is_published'] ?? '0')),
        'is_featured'       => isset($_POST['is_featured']) ? trim((string)$_POST['is_featured']) : '0',
        'seasons'           => $seasonsInput,
        'purposes'          => $purposesInput,
        'related_ids'       => parseRelatedProductIds($_POST['related_ids'] ?? [], $productId),
    ];

    $variantRows      = parseProductVariantsPost($_POST);
    $takenVariantSkus = [];

    foreach ($variantRows as $variantRow) {
        if ($variantRow['sku'] !== '' && isVariantSkuTaken($variantRow['sku'], (int)$variantRow['id'], $productId)) {
            $takenVariantSkus[] = $variantRow['sku'];
        }
    }

    $variantErrors       = validateProductVariantsData($variantRows, $input['sku'], $takenVariantSkus);
    $activeVariantPrices = [];

    foreach ($variantRows as $idx => $variantRow) {
        if (
            !isset($variantErrors[$idx]['price'])
            && $variantRow['is_active'] === '1'
            && preg_match('/^\d+$/', $variantRow['price'])
            && (int)$variantRow['price'] > 0
        ) {
            $activeVariantPrices[] = (int)$variantRow['price'];
        }
    }

    $hasActiveVariants = $activeVariantPrices !== [];

    if ($input['price'] === '' && $hasActiveVariants) {
        $input['price'] = (string)min($activeVariantPrices);
    }

    $categoryId     = (int)$input['category_id'];
    $categoryExists = $categoryId > 0 && getCategoryById($categoryId) !== false;
    $isSlugTaken    = $input['slug'] !== '' && isProductSlugTaken($input['slug'], $productId);
    $isSkuTaken     = $input['sku'] !== '' && isProductSkuTaken($input['sku'], $productId, true);

    $errors = validateProductData($input, $categoryExists, $isSlugTaken, $isSkuTaken);

    $uploadedPhotos = [];
    if (isset($_FILES['photos']['name']) && is_array($_FILES['photos']['name'])) {
        foreach ($_FILES['photos']['name'] as $i => $fileName) {
            $file = [
                'name'     => $fileName,
                'type'     => $_FILES['photos']['type'][$i] ?? '',
                'tmp_name' => $_FILES['photos']['tmp_name'][$i] ?? '',
                'error'    => $_FILES['photos']['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size'     => $_FILES['photos']['size'][$i] ?? 0,
            ];
            if (!isImageUploadEmpty($file)) {
                $uploadedPhotos[] = $file;
            }
        }
    }

    foreach ($uploadedPhotos as $photo) {
        $photoErrors = validateImageUpload($photo, 'product_photo');
        if (!empty($photoErrors)) {
            $errors['photos'] = $photoErrors['file'];
            break;
        }
    }

    $storedFileIds = [];

    if (empty($errors) && empty($variantErrors) && $uploadedPhotos !== []) {
        foreach ($uploadedPhotos as $photo) {
            $fileId = storeUploadedImage($photo, 'product_photo', currentUserId());
            if ($fileId === 0) {
                foreach ($storedFileIds as $savedId) {
                    deleteStoredImage($savedId);
                }
                $storedFileIds    = [];
                $errors['photos'] = 'Не удалось обработать изображение, попробуйте другой файл';
                break;
            }
            $storedFileIds[] = $fileId;
        }
    }

    if (empty($errors) && empty($variantErrors)) {
        $slug = $input['slug'] !== '' ? $input['slug'] : (string)$product['slug'];

        updateProduct($productId, [
            'category_id'       => $categoryId,
            'name'              => $input['name'],
            'slug'              => $slug,
            'sku'               => $input['sku'],
            'short_description' => $input['short_description'],
            'description'       => $input['description'],
            'price'             => (int)$input['price'],
            'old_price'         => $input['old_price'] !== '' ? (int)$input['old_price'] : null,
            'weight_g'          => $input['weight_g'] !== '' ? (int)$input['weight_g'] : null,
            'volume_l'          => $input['volume_l'] !== '' ? (int)$input['volume_l'] : null,
            'material'          => $input['material'],
            'waterproof_mm'     => $input['waterproof_mm'] !== '' ? (int)$input['waterproof_mm'] : null,
            'duration_days'     => $input['duration_days'],
            'is_published'      => (int)$input['is_published'],
            'is_featured'       => (int)$input['is_featured'],
        ], $input['seasons'], $input['purposes'], $variantRows, $input['related_ids']);

        foreach ($storedFileIds as $fileId) {
            addProductImage($productId, $fileId);
        }

        setFlash('success', 'Товар сохранён');
        redirectTo('admin/products');
    }

    if ($uploadedPhotos !== [] && !isset($errors['photos'])) {
        $photosNotice = 'Исправьте ошибки и выберите фотографии ещё раз.';
    }
}

$images = getProductImages($productId);

foreach ($images as &$img) {
    $img['thumb'] = getImageVariant($img['variants'], 'thumb');
}
unset($img);

renderTemplate('admin/pages/products/form.tpl', [
    'product'           => $product,
    'categories'        => $categories,
    'seasonsList'       => PRODUCT_SEASONS,
    'purposesList'      => PRODUCT_PURPOSES,
    'relatedGroups'     => getRelatedProductGroups($productId),
    'images'            => $images,
    'input'             => $input,
    'errors'            => $errors,
    'variantRows'       => $variantRows,
    'variantErrors'     => $variantErrors,
    'hasActiveVariants' => $hasActiveVariants,
    'photosNotice'      => $photosNotice,
    'success'           => getFlash('success'),
]);
