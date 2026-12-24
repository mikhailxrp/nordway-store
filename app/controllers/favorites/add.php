<?php

require_once ROOT . 'app/models/products.php';
require_once ROOT . 'app/services/cart.php';
require_once ROOT . 'app/services/favorites.php';

if (!isPost() || !verifyCsrfToken($_POST['_csrf'] ?? '')) {
    abort404();
}

$returnPath = resolveCartReturnPath(
    (string)($_POST['return_to'] ?? ''),
    (string)($_SERVER['HTTP_REFERER'] ?? '')
);

$productId = (int)($_POST['product_id'] ?? 0);

if ($productId <= 0 || getPublishedProductById($productId) === false) {
    setFlash('error', 'Товар не найден или снят с публикации.');
    redirectTo($returnPath);
}

$status = addToFavorites($productId);

if ($status === 'added') {
    setFlash('success', 'Товар добавлен в избранное.');
} elseif ($status === 'exists') {
    setFlash('success', 'Товар уже в избранном.');
} elseif ($status === 'limit') {
    setFlash('error', 'В избранном помещается не больше ' . FAVORITES_LIMIT . ' товаров. Уберите лишние, чтобы добавить новый.');
} else {
    setFlash('error', 'Не удалось добавить товар в избранное.');
}

redirectTo($returnPath);
