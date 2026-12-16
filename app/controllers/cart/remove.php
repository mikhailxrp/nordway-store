<?php

require_once ROOT . 'app/services/cart.php';

if (!isPost() || !verifyCsrfToken($_POST['_csrf'] ?? '')) {
    abort404();
}

$productId = (int)($_POST['product_id'] ?? 0);

if ($productId > 0 && removeCartItem($productId)) {
    setFlash('success', 'Товар удалён из корзины');
}

redirectTo('cart');
