<?php

require_once ROOT . 'app/models/products.php';
require_once ROOT . 'app/services/images.php';

if (!isPost() || !verifyCsrfToken($_POST['_csrf'] ?? '')) {
    abort404();
}

$product = getProductById($productId);
requireFound($product);

$image = getProductImageById($imageId, $productId);
requireFound($image);

deleteProductImage($imageId);

if ((int)($image['file_id'] ?? 0) > 0) {
    deleteStoredImage((int)$image['file_id']);
}

setFlash('success', 'Фотография удалена');
redirectTo('admin/products/' . $productId . '/edit');
