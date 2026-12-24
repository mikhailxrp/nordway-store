<?php

/*
Отзыв покупателя о товаре: /account/reviews/{product_id}.
Одна форма и для нового отзыва, и для правки своего.
$productId уже проверен через requireNumericId() в под-роутере account/index.php.
*/

require_once ROOT . 'app/models/users.php';
require_once ROOT . 'app/models/products.php';
require_once ROOT . 'app/services/account.php';
require_once ROOT . 'app/services/images.php';
require_once ROOT . 'app/services/reviews.php';
require_once ROOT . 'app/validators/ReviewValidator.php';

$user = getUserById(currentUserId());
requireFound($user);

$product = getProductById($productId);
requireFound($product);

$review = getUserReview((int)$user['id'], $productId);

if (!canUserReviewProduct((int)$user['id'], $product, $review !== false)) {
    abort404();
}

$errors = [];
$input  = [
    'rating'      => $review !== false ? (int)$review['rating'] : 0,
    'author_name' => $review !== false
        ? (string)$review['author_name']
        : mb_substr((string)$user['name'], 0, REVIEW_AUTHOR_MAX),
    'body'        => $review !== false ? (string)$review['body'] : '',
];

if (isPost()) {
    if (!verifyCsrfToken($_POST['_csrf'] ?? '')) {
        abort404();
    }

    $input = [
        'rating'      => (int)($_POST['rating'] ?? 0),
        'author_name' => trim((string)($_POST['author_name'] ?? '')),
        'body'        => postText('body'),
    ];

    $errors = validateReviewData($input);

    if (empty($errors)) {
        saveUserReview((int)$user['id'], $productId, $input);

        setFlash('success', 'Спасибо! Отзыв отправлен на проверку.');
        redirectTo('account/reviews/' . $productId);
    }
}

$images = getProductImages($productId);

renderTemplate('pages/account/review.tpl', [
    'account'    => buildAccountSummary($user, 'orders'),
    'product'    => $product,
    'cover'      => $images !== [] ? getImageVariant($images[0]['variants'], 'thumb') : null,
    'review'     => $review !== false ? $review : null,
    'statusInfo' => $review !== false ? REVIEW_STATUSES[$review['status']] : null,
    'ratings'    => REVIEW_RATINGS,
    'input'      => $input,
    'errors'     => $errors,
]);
