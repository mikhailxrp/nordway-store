<?php

require_once ROOT . 'app/services/cart.php';
require_once ROOT . 'app/services/compare.php';

if (!isPost() || !verifyCsrfToken($_POST['_csrf'] ?? '')) {
    abort404();
}

$returnPath = resolveCartReturnPath(
    (string)($_POST['return_to'] ?? ''),
    (string)($_SERVER['HTTP_REFERER'] ?? '')
);

$productId = (int)($_POST['product_id'] ?? 0);

if ($productId <= 0) {
    setFlash('error', 'Некорректный идентификатор товара.');
    redirectTo($returnPath);
}

if (removeFromCompare($productId)) {
    setFlash('success', 'Товар убран из сравнения.');
}

redirectTo($returnPath);
