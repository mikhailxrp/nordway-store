<?php

require_once ROOT . 'app/models/products.php';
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
    setFlash('error', 'Товар не найден или недоступен для сравнения.');
    redirectTo($returnPath);
}

$product = getPublishedProductById($productId);
if ($product === false) {
    setFlash('error', 'Товар не найден или снят с публикации.');
    redirectTo($returnPath);
}

$status = addToCompare($productId);

if ($status === 'added') {
    setFlash('success', 'Товар добавлен в сравнение.');
} elseif ($status === 'exists') {
    setFlash('success', 'Товар уже в списке сравнения.');
} elseif ($status === 'limit') {
    setFlash('error', 'Можно сравнить не больше ' . COMPARE_LIMIT . ' товаров. Уберите лишний на странице сравнения.');
} else {
    setFlash('error', 'Не удалось добавить товар в сравнение.');
}

redirectTo($returnPath);
