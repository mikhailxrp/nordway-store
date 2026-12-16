<?php

/*
Публичная карточка товара:
    /product/{slug} → опубликованный товар; черновик или неизвестный slug — 404.
*/

require_once ROOT . 'app/models/products.php';
require_once ROOT . 'app/services/images.php';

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

$price           = (int)$product['price'];
$oldPrice        = $product['old_price'] !== null ? (int)$product['old_price'] : null;
$discountPercent = ($oldPrice !== null && $oldPrice > $price)
    ? (int)round((1 - $price / $oldPrice) * 100)
    : 0;

$specTiles = [];
if ($product['volume_l'] !== null) {
    $specTiles[] = ['icon' => 'volume', 'label' => 'Объём', 'value' => (int)$product['volume_l'] . ' л'];
}
if ($product['weight_g'] !== null) {
    $specTiles[] = ['icon' => 'weight', 'label' => 'Вес', 'value' => number_format((int)$product['weight_g'], 0, '', ' ') . ' г'];
}
if ($product['material'] !== '') {
    $specTiles[] = ['icon' => 'material', 'label' => 'Материал', 'value' => (string)$product['material']];
}
if ($product['waterproof_mm'] !== null) {
    $specTiles[] = ['icon' => 'waterproof', 'label' => 'Водозащита', 'value' => number_format((int)$product['waterproof_mm'], 0, '', ' ') . ' мм'];
}
if ($product['duration_days'] !== '') {
    $specTiles[] = ['icon' => 'duration', 'label' => 'Длительность похода', 'value' => (string)$product['duration_days']];
}

$specRows = [
    ['term' => 'Категория', 'value' => (string)$product['category_name']],
    ['term' => 'Артикул', 'value' => (string)$product['sku']],
];
foreach ($specTiles as $tile) {
    $specRows[] = ['term' => $tile['label'], 'value' => $tile['value']];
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

renderTemplate('pages/product/view.tpl', [
    'product'               => $product,
    'images'                => $images,
    'discountPercent'       => $discountPercent,
    'specTiles'             => $specTiles,
    'specRows'              => $specRows,
    'descriptionParagraphs' => $descriptionParagraphs,
]);
