<?php

/*
Удаление отзыва (POST).
$reviewId задан в app/controllers/admin/reviews/index.php через requireNumericId().
*/

require_once ROOT . 'app/services/reviews.php';

if (!isPost() || !verifyCsrfToken($_POST['_csrf'] ?? '')) {
    abort404();
}

requireFound(getReviewById($reviewId));
deleteReview($reviewId);

setFlash('success', 'Отзыв удалён');
redirectTo('admin/reviews?status=' . normalizeReviewFilter($_POST['filter'] ?? ''));
