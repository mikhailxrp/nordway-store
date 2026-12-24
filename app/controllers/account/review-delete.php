<?php

/*
Удаление своего отзыва (POST /account/reviews/{product_id}/delete).
$productId уже проверен через requireNumericId() в под-роутере account/index.php.
*/

require_once ROOT . 'app/models/reviews.php';

if (!isPost() || !verifyCsrfToken($_POST['_csrf'] ?? '')) {
    abort404();
}

if (!deleteUserReview(currentUserId(), $productId)) {
    abort404();
}

setFlash('success', 'Отзыв удалён.');
redirectTo('account');
