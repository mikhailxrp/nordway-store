<?php

require_once ROOT . 'app/models/categories.php';
require_once ROOT . 'app/models/products.php';
require_once ROOT . 'app/services/images.php';

$categories          = getCategoriesWithPublishedCount();
$totalPublishedCount = countPublishedProducts();
$activeCategory      = null;

if ($categorySlug !== '') {
    $activeCategory = getCategoryBySlug($categorySlug);
    requireFound($activeCategory);
    $products = getPublishedProducts((int)$activeCategory['id']);
} else {
    $products = getPublishedProducts();
}

foreach ($products as &$product) {
    $product['cover'] = getImageVariant($product['cover_variants'], 'card');

    $price    = (int)$product['price'];
    $oldPrice = $product['old_price'] !== null ? (int)$product['old_price'] : null;

    $product['discount_percent'] = ($oldPrice !== null && $oldPrice > $price)
        ? (int)round((1 - $price / $oldPrice) * 100)
        : 0;

    $metaParts = [];
    if ($product['volume_l'] !== null) {
        $metaParts[] = (int)$product['volume_l'] . ' л';
    }
    if ($product['weight_g'] !== null) {
        $metaParts[] = number_format((int)$product['weight_g'], 0, '', ' ') . ' г';
    }
    if ($product['duration_days'] !== '') {
        $metaParts[] = (string)$product['duration_days'];
    }
    if ($metaParts === []) {
        $metaParts[] = (string)$product['category_name'];
    }

    $product['meta_line'] = implode(' / ', $metaParts);
}
unset($product);

renderTemplate('pages/catalog/list.tpl', [
    'categories'          => $categories,
    'activeCategory'      => $activeCategory,
    'totalPublishedCount' => $totalPublishedCount,
    'products'            => $products,
]);
