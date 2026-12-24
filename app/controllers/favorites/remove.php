<?php

require_once ROOT . 'app/services/cart.php';
require_once ROOT . 'app/services/favorites.php';

if (!isPost() || !verifyCsrfToken($_POST['_csrf'] ?? '')) {
    abort404();
}

$returnPath = resolveCartReturnPath(
    (string)($_POST['return_to'] ?? ''),
    (string)($_SERVER['HTTP_REFERER'] ?? '')
);

if (removeFromFavorites((int)($_POST['product_id'] ?? 0))) {
    setFlash('success', 'Товар убран из избранного.');
}

redirectTo($returnPath);
