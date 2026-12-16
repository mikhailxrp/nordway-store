<?php

require_once ROOT . 'app/models/products.php';
require_once ROOT . 'app/services/images.php';

if (!isPost() || !verifyCsrfToken($_POST['_csrf'] ?? '')) {
    abort404();
}

$product = getProductById($productId);
requireFound($product);

$fileIds = getProductImageFileIds($productId);

deleteProduct($productId);

foreach ($fileIds as $fileId) {
    deleteStoredImage($fileId);
}

setFlash('success', 'Товар удалён');
redirectTo('admin/products');
