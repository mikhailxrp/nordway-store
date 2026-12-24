<?php

/*
Одобрить или отклонить отзыв (POST).
$reviewId задан в app/controllers/admin/reviews/index.php через requireNumericId().
*/

require_once ROOT . 'app/services/reviews.php';
require_once ROOT . 'app/validators/ReviewValidator.php';

if (!isPost() || !verifyCsrfToken($_POST['_csrf'] ?? '')) {
    abort404();
}

$review = getReviewById($reviewId);
requireFound($review);

$status     = trim((string)($_POST['status'] ?? ''));
$returnPath = 'admin/reviews?status=' . normalizeReviewFilter($_POST['filter'] ?? '');
$errors     = validateReviewModerationStatus($status);

if ($errors !== []) {
    setFlash('error', $errors['status']);
    redirectTo($returnPath);
}

if (!updateReviewStatus($reviewId, $status, trim((string)($_POST['updated_at'] ?? '')))) {
    setFlash('error', 'Покупатель изменил отзыв, пока вы его читали. Проверьте новый текст.');
    redirectTo('admin/reviews?status=pending');
}

setFlash('success', $status === 'approved' ? 'Отзыв опубликован' : 'Отзыв отклонён');
redirectTo($returnPath);
