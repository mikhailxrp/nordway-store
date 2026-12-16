<?php

require_once ROOT . 'app/models/products.php';
require_once ROOT . 'app/services/cart.php';

if (!isPost() || !verifyCsrfToken($_POST['_csrf'] ?? '')) {
    abort404();
}

$returnPath = resolveCartReturnPath(
    (string)($_POST['return_to'] ?? ''),
    (string)($_SERVER['HTTP_REFERER'] ?? '')
);

$productId = (int)($_POST['product_id'] ?? 0);
$quantity  = (int)($_POST['quantity'] ?? 1);

if ($productId <= 0) {
    setFlash('error', 'Товар не найден или недоступен для заказа.');
    redirectTo($returnPath);
}

if ($quantity < 1 || $quantity > CART_MAX_ITEM_QTY) {
    setFlash('error', 'Укажите количество от 1 до ' . CART_MAX_ITEM_QTY . '.');
    redirectTo($returnPath);
}

$product = getPublishedProductById($productId);
if ($product === false) {
    setFlash('error', 'Товар не найден или снят с публикации.');
    redirectTo($returnPath);
}

addCartItem($productId, $quantity);
setFlash('success', 'Товар добавлен в корзину');
redirectTo($returnPath);
