<?php

/*
Избранное покупателя или гостя: карточки товаров, новые сверху.
*/

require_once ROOT . 'app/models/products.php';
require_once ROOT . 'app/services/images.php';
require_once ROOT . 'app/services/reviews.php';
require_once ROOT . 'app/helpers/reviews.php';
require_once ROOT . 'app/services/favorites.php';

$favoriteIds  = getVisibleFavoriteIds();
$productsById = getPublishedProductsByIds($favoriteIds);
$products     = [];

foreach ($favoriteIds as $favoriteId) {
    if (!isset($productsById[$favoriteId])) {
        continue;
    }

    $product          = $productsById[$favoriteId];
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
    $products[]           = $product;
}

$products = attachProductRatings($products);

renderTemplate('pages/favorites/view.tpl', [
    'products'      => $products,
    'productsCount' => count($products),
]);
