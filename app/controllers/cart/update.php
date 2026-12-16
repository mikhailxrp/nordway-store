<?php

require_once ROOT . 'app/models/products.php';
require_once ROOT . 'app/services/cart.php';

if (!isPost() || !verifyCsrfToken($_POST['_csrf'] ?? '')) {
    abort404();
}

$productId = (int)($_POST['product_id'] ?? 0);
$quantity  = (int)($_POST['quantity'] ?? 0);

if ($productId <= 0 || $quantity < 1 || $quantity > CART_MAX_ITEM_QTY) {
    setFlash('error', 'Укажите количество от 1 до ' . CART_MAX_ITEM_QTY . '.');
    redirectTo('cart');
}

$product = getPublishedProductById($productId);
if ($product === false) {
    removeCartItem($productId);
    setFlash('error', 'Товар снят с публикации и убран из корзины.');
    redirectTo('cart');
}

if (updateCartItem($productId, $quantity)) {
    setFlash('success', 'Количество обновлено');
}

redirectTo('cart');
