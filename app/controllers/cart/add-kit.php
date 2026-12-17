<?php

require_once ROOT . 'app/models/products.php';
require_once ROOT . 'app/services/cart.php';

if (!isPost() || !verifyCsrfToken($_POST['_csrf'] ?? '')) {
    abort404();
}

$resolvedReturn = resolveCartReturnPath(
    (string)($_POST['return_to'] ?? ''),
    (string)($_SERVER['HTTP_REFERER'] ?? '')
);
$errorReturnPath = $resolvedReturn === 'cart' ? 'planner' : $resolvedReturn;

$rawIds       = $_POST['product_id'] ?? [];
$requestedIds = [];

if (is_array($rawIds)) {
    foreach ($rawIds as $rawId) {
        $id = (int)$rawId;
        if ($id > 0 && !in_array($id, $requestedIds, true)) {
            $requestedIds[] = $id;
        }
    }
}

if ($requestedIds === []) {
    setFlash('error', 'Не выбрано ни одной позиции для добавления в корзину.');
    redirectTo($errorReturnPath);
}

$publishedProducts = getPublishedProductsByIds($requestedIds);
$addedCount        = 0;

foreach ($requestedIds as $productId) {
    if (!isset($publishedProducts[$productId])) {
        continue;
    }

    addCartItem($productId, 1);
    $addedCount++;
}

if ($addedCount === 0) {
    setFlash('error', 'Подходящие опубликованные товары из комплекта не найдены.');
    redirectTo($errorReturnPath);
}

setFlash(
    'success',
    'Добавлено в корзину: ' . $addedCount . ' ' . pluralRu($addedCount, 'товар', 'товара', 'товаров')
);
redirectTo('cart');
