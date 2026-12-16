<?php

require_once ROOT . 'app/models/products.php';
require_once ROOT . 'app/services/images.php';

$products = getAllProducts();

foreach ($products as &$product) {
    $product['cover'] = getImageVariant($product['cover_variants'], 'thumb');
}
unset($product);

renderTemplate('admin/pages/products/list.tpl', [
    'products' => $products,
    'success'  => getFlash('success'),
    'error'    => getFlash('error'),
]);
