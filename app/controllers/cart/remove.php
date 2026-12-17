<?php

require_once ROOT . 'app/services/cart.php';

if (!isPost() || !verifyCsrfToken($_POST['_csrf'] ?? '')) {
    abort404();
}

$productId = (int)($_POST['product_id'] ?? 0);
$variantId = (int)($_POST['variant_id'] ?? 0);

if ($productId > 0 && $variantId >= 0 && removeCartItem($productId, $variantId)) {
    setFlash('success', 'Товар удалён из корзины');
}

redirectTo('cart');
