<?php

require_once ROOT . 'config/catalog.php';
require_once ROOT . 'app/models/products.php';
require_once ROOT . 'app/services/images.php';
require_once ROOT . 'app/services/cart.php';
require_once ROOT . 'app/services/compare.php';

$compareIds   = getCompareIds();
$productsById = getPublishedProductsByIds($compareIds);

$validIds    = [];
$rawProducts = [];

foreach ($compareIds as $id) {
    if (isset($productsById[$id])) {
        $validIds[]    = $id;
        $rawProducts[] = $productsById[$id];
    }
}

if ($validIds !== $compareIds) {
    syncCompareIds($validIds);
}

$seasonsByProduct  = getProductSeasonsByIds($validIds);
$purposesByProduct = getProductPurposesByIds($validIds);

$products = [];
foreach ($rawProducts as $row) {
    $pid         = (int)$row['id'];
    $price       = (int)$row['price'];
    $oldPrice    = $row['old_price'] !== null ? (int)$row['old_price'] : null;
    $hasVariants = !empty($row['has_variants']);

    $seasonLabels = [];
    foreach (array_keys(PRODUCT_SEASONS) as $seasonKey) {
        if (in_array($seasonKey, $seasonsByProduct[$pid] ?? [], true)) {
            $seasonLabels[] = PRODUCT_SEASONS[$seasonKey];
        }
    }

    $purposeLabels = [];
    foreach (array_keys(PRODUCT_PURPOSES) as $purposeKey) {
        if (in_array($purposeKey, $purposesByProduct[$pid] ?? [], true)) {
            $purposeLabels[] = PRODUCT_PURPOSES[$purposeKey];
        }
    }

    $products[] = [
        'id'            => $pid,
        'name'          => (string)$row['name'],
        'slug'          => (string)$row['slug'],
        'sku'           => (string)$row['sku'],
        'category_name' => (string)$row['category_name'],
        'category_slug' => (string)$row['category_slug'],
        'price'         => $price,
        'old_price'     => $oldPrice,
        'has_variants'  => $hasVariants,
        'price_text'    => ($hasVariants ? 'от ' : '') . formatPrice($price),
        'weight_text'   => $row['weight_g'] !== null ? formatWeightGrams((int)$row['weight_g']) : '—',
        'volume_text'   => $row['volume_l'] !== null ? (int)$row['volume_l'] . ' л' : '—',
        'material_text' => trim((string)$row['material']) !== '' ? (string)$row['material'] : '—',
        'waterproof_text' => $row['waterproof_mm'] !== null
            ? number_format((int)$row['waterproof_mm'], 0, '', ' ') . ' мм'
            : '—',
        'seasons_text'  => $seasonLabels !== [] ? implode(', ', $seasonLabels) : '—',
        'purposes_text' => $purposeLabels !== [] ? implode(', ', $purposeLabels) : '—',
        'cover'         => getImageVariant($row['cover_variants'], 'card'),
    ];
}

$rowDefinitions = [
    ['key' => 'price_text',      'label' => 'Цена',        'tabular' => true,  'strong' => true],
    ['key' => 'category_name',   'label' => 'Категория',   'tabular' => false, 'strong' => false],
    ['key' => 'weight_text',     'label' => 'Вес',         'tabular' => true,  'strong' => false],
    ['key' => 'volume_text',     'label' => 'Объём',       'tabular' => true,  'strong' => false],
    ['key' => 'material_text',   'label' => 'Материал',    'tabular' => false, 'strong' => false],
    ['key' => 'waterproof_text', 'label' => 'Водозащита',  'tabular' => true,  'strong' => false],
    ['key' => 'seasons_text',    'label' => 'Сезонность',  'tabular' => false, 'strong' => false],
    ['key' => 'purposes_text',   'label' => 'Назначение',  'tabular' => false, 'strong' => false],
];

$productsCount = count($products);
$specRows      = [];
$diffRowsCount = 0;

foreach ($rowDefinitions as $def) {
    $values = [];
    foreach ($products as $item) {
        $values[] = (string)$item[$def['key']];
    }

    $isDiff = $productsCount > 1 && count(array_unique($values)) > 1;
    if ($isDiff) {
        $diffRowsCount++;
    }

    $specRows[] = [
        'label'   => $def['label'],
        'values'  => $values,
        'is_diff' => $isDiff,
        'tabular' => $def['tabular'],
        'strong'  => $def['strong'],
    ];
}

renderTemplate('pages/compare/view.tpl', [
    'products'      => $products,
    'productsCount' => $productsCount,
    'compareLimit'  => COMPARE_LIMIT,
    'specRows'      => $specRows,
    'diffRowsCount' => $diffRowsCount,
]);
