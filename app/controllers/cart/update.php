<?php

require_once ROOT . 'app/models/products.php';
require_once ROOT . 'app/models/product-variants.php';
require_once ROOT . 'app/services/cart.php';

if (!isPost() || !verifyCsrfToken($_POST['_csrf'] ?? '')) {
    abort404();
}

$productId = (int)($_POST['product_id'] ?? 0);
$variantId = (int)($_POST['variant_id'] ?? 0);
$quantity  = (int)($_POST['quantity'] ?? 0);

if ($productId <= 0 || $variantId < 0 || $quantity < 1 || $quantity > CART_MAX_ITEM_QTY) {
    setFlash('error', 'Укажите количество от 1 до ' . CART_MAX_ITEM_QTY . '.');
    redirectTo('cart');
}

$product = getPublishedProductById($productId);
if ($product === false) {
    removeCartItem($productId, $variantId);
    setFlash('error', 'Товар снят с публикации и убран из корзины.');
    redirectTo('cart');
}

if ($variantId > 0) {
    $variant = getProductVariantById($variantId);
    if ($variant === false || (int)$variant['product_id'] !== $productId || (int)$variant['is_active'] !== 1) {
        removeCartItem($productId, $variantId);
        setFlash('error', 'Вариант товара больше недоступен и убран из корзины.');
        redirectTo('cart');
    }
} elseif (hasActiveProductVariants($productId)) {
    removeCartItem($productId, 0);
    setFlash('error', 'У товара появились варианты — выберите нужный вариант в карточке.');
    redirectTo('cart');
}

if (updateCartItem($productId, $quantity, $variantId)) {
    setFlash('success', 'Количество обновлено');
}

redirectTo('cart');
