<?php

/*
Публичная карточка товара:
    /product/{slug} → опубликованный товар; черновик или неизвестный slug — 404.
*/

require_once ROOT . 'app/models/products.php';
require_once ROOT . 'app/models/product-variants.php';
require_once ROOT . 'app/services/images.php';
require_once ROOT . 'app/services/related-products.php';
require_once ROOT . 'app/services/reviews.php';
require_once ROOT . 'app/helpers/reviews.php';

$productSlug = (string)($segments[1] ?? '');

if ($productSlug === '' || isset($segments[2])) {
    abort404();
}

$product = getPublishedProductBySlug($productSlug);
requireFound($product);

$rawImages = getProductImages((int)$product['id']);
$images    = [];

foreach ($rawImages as $index => $row) {
    $thumb = getImageVariant($row['variants'], 'thumb');
    $full  = getImageVariant($row['variants'], 'full');

    if ($full === null) {
        continue;
    }

    $images[] = [
        'thumb' => $thumb,
        'full'  => $full,
        'alt'   => $product['name'] . ' — фото ' . ($index + 1),
    ];
}

$activeVariants = getActiveProductVariants((int)$product['id']);
$hasVariants    = $activeVariants !== [];
$defaultVariant = $hasVariants ? $activeVariants[0] : null;

$uniqueSizes  = [];
$uniqueColors = [];
$hasAnyWeight = $product['weight_g'] !== null;
$hasAnyVolume = $product['volume_l'] !== null;

foreach ($activeVariants as $variant) {
    $sizeLabel = (string)$variant['size_label'];
    $colorName = (string)$variant['color_name'];
    $colorHex  = (string)$variant['color_hex'];

    if ($sizeLabel !== '' && !in_array($sizeLabel, $uniqueSizes, true)) {
        $uniqueSizes[] = $sizeLabel;
    }

    if ($colorName !== '' && !isset($uniqueColors[$colorName])) {
        $isLight = false;
        if (preg_match('/^#([0-9A-Fa-f]{2})([0-9A-Fa-f]{2})([0-9A-Fa-f]{2})$/', $colorHex, $m)) {
            $channels = [hexdec($m[1]) / 255, hexdec($m[2]) / 255, hexdec($m[3]) / 255];
            $linear   = array_map(
                static fn (float $c): float => $c <= 0.03928 ? ($c / 12.92) : (($c + 0.055) / 1.055) ** 2.4,
                $channels
            );
            $luminance = 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
            $isLight   = $luminance > 0.179;
        }

        $uniqueColors[$colorName] = [
            'name'     => $colorName,
            'hex'      => preg_match('/^#[0-9A-Fa-f]{6}$/', $colorHex) ? $colorHex : '',
            'is_light' => $isLight,
        ];
    }

    if ($variant['weight_g'] !== null) {
        $hasAnyWeight = true;
    }
    if ($variant['volume_l'] !== null) {
        $hasAnyVolume = true;
    }
}

$uniqueColors = array_values($uniqueColors);

$sizeGroupLabel = 'Размер';
if ($uniqueSizes !== []) {
    $allLiters = true;
    foreach ($uniqueSizes as $sz) {
        if (!preg_match('/\bл$/u', $sz)) {
            $allLiters = false;
            break;
        }
    }
    if ($allLiters) {
        $sizeGroupLabel = 'Объём';
    }
}

$defaultSize  = $defaultVariant !== null ? (string)$defaultVariant['size_label'] : '';
$defaultColor = $defaultVariant !== null ? (string)$defaultVariant['color_name'] : '';

$availableColorsForDefaultSize = [];
foreach ($activeVariants as $variant) {
    if ($uniqueSizes === [] || (string)$variant['size_label'] === $defaultSize) {
        $availableColorsForDefaultSize[(string)$variant['color_name']] = true;
    }
}

$displaySku   = $defaultVariant !== null ? (string)$defaultVariant['sku'] : (string)$product['sku'];
$displayPrice = $defaultVariant !== null ? (int)$defaultVariant['price'] : (int)$product['price'];
$displayOld   = $defaultVariant !== null
    ? ($defaultVariant['old_price'] !== null ? (int)$defaultVariant['old_price'] : null)
    : ($product['old_price'] !== null ? (int)$product['old_price'] : null);

$discountPercent = ($displayOld !== null && $displayOld > $displayPrice)
    ? (int)round((1 - $displayPrice / $displayOld) * 100)
    : 0;

$baseWeightG    = $product['weight_g'] !== null ? (int)$product['weight_g'] : null;
$baseVolumeL    = $product['volume_l'] !== null ? (int)$product['volume_l'] : null;
$displayWeightG = $defaultVariant !== null && $defaultVariant['weight_g'] !== null
    ? (int)$defaultVariant['weight_g']
    : $baseWeightG;
$displayVolumeL = $defaultVariant !== null && $defaultVariant['volume_l'] !== null
    ? (int)$defaultVariant['volume_l']
    : $baseVolumeL;

$variantsJsonPayload = [];
foreach ($activeVariants as $variant) {
    $vPrice    = (int)$variant['price'];
    $vOldPrice = $variant['old_price'] !== null ? (int)$variant['old_price'] : null;
    $vDiscount = ($vOldPrice !== null && $vOldPrice > $vPrice)
        ? (int)round((1 - $vPrice / $vOldPrice) * 100)
        : 0;
    $vWeightG  = $variant['weight_g'] !== null ? (int)$variant['weight_g'] : $baseWeightG;
    $vVolumeL  = $variant['volume_l'] !== null ? (int)$variant['volume_l'] : $baseVolumeL;

    $variantsJsonPayload[] = [
        'id'               => (int)$variant['id'],
        'size_label'       => (string)$variant['size_label'],
        'color_name'       => (string)$variant['color_name'],
        'color_hex'        => (string)$variant['color_hex'],
        'sku'              => (string)$variant['sku'],
        'price'            => $vPrice,
        'price_formatted'  => formatPrice($vPrice),
        'old_price'        => $vOldPrice,
        'old_price_formatted' => ($vOldPrice !== null && $vOldPrice > $vPrice) ? formatPrice($vOldPrice) : '',
        'discount_percent' => $vDiscount,
        'weight_g'         => $vWeightG,
        'weight_formatted' => $vWeightG !== null ? number_format($vWeightG, 0, '', ' ') . ' г' : '',
        'volume_l'         => $vVolumeL,
        'volume_formatted' => $vVolumeL !== null ? $vVolumeL . ' л' : '',
    ];
}

$variantsJson = json_encode(
    $variantsJsonPayload,
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);

$specTiles = [];
if ($hasAnyVolume) {
    $specTiles[] = [
        'icon'      => 'volume',
        'label'     => 'Объём',
        'value'     => $displayVolumeL !== null ? $displayVolumeL . ' л' : '—',
        'data_attr' => 'data-product-volume-spec',
    ];
}
if ($hasAnyWeight) {
    $specTiles[] = [
        'icon'      => 'weight',
        'label'     => 'Вес',
        'value'     => $displayWeightG !== null ? number_format($displayWeightG, 0, '', ' ') . ' г' : '—',
        'data_attr' => 'data-product-weight-spec',
    ];
}
if ($product['material'] !== '') {
    $specTiles[] = ['icon' => 'material', 'label' => 'Материал', 'value' => (string)$product['material'], 'data_attr' => ''];
}
if ($product['waterproof_mm'] !== null) {
    $specTiles[] = ['icon' => 'waterproof', 'label' => 'Водозащита', 'value' => number_format((int)$product['waterproof_mm'], 0, '', ' ') . ' мм', 'data_attr' => ''];
}
if ($product['duration_days'] !== '') {
    $specTiles[] = ['icon' => 'duration', 'label' => 'Длительность похода', 'value' => (string)$product['duration_days'], 'data_attr' => ''];
}

$specRows = [
    ['term' => 'Категория', 'value' => (string)$product['category_name'], 'data_attr' => ''],
    ['term' => 'Артикул', 'value' => $displaySku, 'data_attr' => 'data-product-sku-spec'],
];
foreach ($specTiles as $tile) {
    $specRows[] = [
        'term'      => $tile['label'],
        'value'     => $tile['value'],
        'data_attr' => $tile['data_attr'] !== '' ? $tile['data_attr'] . '-row' : '',
    ];
}

$descriptionParagraphs = [];
$descriptionSource     = trim((string)$product['description']);
if ($descriptionSource !== '') {
    $parts = preg_split('/\n{2,}/', $descriptionSource) ?: [];
    foreach ($parts as $part) {
        $trimmed = trim($part);
        if ($trimmed !== '') {
            $descriptionParagraphs[] = $trimmed;
        }
    }
}

$productId      = (int)$product['id'];
$ratingSummary  = buildRatingSummary(getProductRatingCounts($productId));
$showAllReviews = ($_GET['reviews'] ?? '') === 'all';
$reviewCards    = $ratingSummary !== null
    ? array_map('prepareReviewCard', getApprovedProductReviews($productId, $showAllReviews ? null : REVIEWS_ON_PRODUCT_PAGE))
    : [];

$ownReview = isCustomer() ? getUserReview(currentUserId(), $productId) : false;
$canReview = isCustomer() && canUserReviewProduct(currentUserId(), $product, $ownReview !== false);

renderTemplate('pages/product/view.tpl', [
    'ratingSummary'                 => $ratingSummary,
    'reviewCards'                   => $reviewCards,
    'showAllReviews'                => $showAllReviews,
    'canReview'                     => $canReview,
    'ownReviewStatus'               => $ownReview !== false ? REVIEW_STATUSES[$ownReview['status']] : null,
    'product'                       => $product,
    'images'                        => $images,
    'hasVariants'                   => $hasVariants,
    'defaultVariant'                => $defaultVariant,
    'uniqueSizes'                   => $uniqueSizes,
    'uniqueColors'                  => $uniqueColors,
    'sizeGroupLabel'                => $sizeGroupLabel,
    'defaultSize'                   => $defaultSize,
    'defaultColor'                  => $defaultColor,
    'availableColorsForDefaultSize' => $availableColorsForDefaultSize,
    'variantsJson'                  => $variantsJson !== false ? $variantsJson : '[]',
    'displaySku'                    => $displaySku,
    'displayPrice'                  => $displayPrice,
    'displayOld'                    => $displayOld,
    'discountPercent'               => $discountPercent,
    'specTiles'                     => $specTiles,
    'specRows'                      => $specRows,
    'descriptionParagraphs'         => $descriptionParagraphs,
    'relatedProducts'               => getRelatedProductCards([$productId]),
]);
