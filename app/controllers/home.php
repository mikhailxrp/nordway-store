<?php

/*
Контроллер главной страницы-витрины NORDWAY.
Принимает запрос → зовёт модели категорий и товаров → готовит данные для шаблона.
*/

require_once ROOT . 'app/models/categories.php';
require_once ROOT . 'app/models/products.php';
require_once ROOT . 'app/services/images.php';

const HOME_CATEGORIES_LIMIT = 6;
const HOME_FEATURED_LIMIT   = 4;

$categories = getHomeCategories(HOME_CATEGORIES_LIMIT);

foreach ($categories as &$category) {
    $category['cover'] = getImageVariant($category['cover_variants'], 'card');
}
unset($category);

$featuredProducts = getFeaturedProducts(HOME_FEATURED_LIMIT);

foreach ($featuredProducts as &$product) {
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

renderTemplate('pages/home.tpl', [
    'categories'       => $categories,
    'featuredProducts' => $featuredProducts,
]);
