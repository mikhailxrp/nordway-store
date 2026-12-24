<?php

/*
Валидатор отзыва о товаре и статуса модерации. SQL не выполняет.
*/

require_once ROOT . 'config/reviews.php';

function validateReviewData(array $data): array
{
    $errors = [];

    if (!array_key_exists((int)($data['rating'] ?? 0), REVIEW_RATINGS)) {
        $errors['rating'] = 'Поставьте оценку от 1 до 5';
    }

    $authorName = trim((string)($data['author_name'] ?? ''));
    if ($authorName === '') {
        $errors['author_name'] = 'Введите имя, которым подписать отзыв';
    } elseif (mb_strlen($authorName) > REVIEW_AUTHOR_MAX) {
        $errors['author_name'] = 'Имя — не длиннее ' . REVIEW_AUTHOR_MAX . ' символов';
    }

    $bodyLength = mb_strlen((string)($data['body'] ?? ''));
    if ($bodyLength === 0) {
        $errors['body'] = 'Напишите отзыв';
    } elseif ($bodyLength < REVIEW_BODY_MIN) {
        $errors['body'] = 'Отзыв слишком короткий — нужно хотя бы ' . REVIEW_BODY_MIN . ' символов';
    } elseif ($bodyLength > REVIEW_BODY_MAX) {
        $errors['body'] = 'Отзыв — не длиннее ' . REVIEW_BODY_MAX . ' символов, сейчас ' . $bodyLength;
    }

    return $errors;
}

/*
Администратор может только одобрить или отклонить: вернуть отзыв
в «На проверке» может лишь правка покупателя.
*/
function validateReviewModerationStatus(string $status): array
{
    return in_array($status, ['approved', 'rejected'], true)
        ? []
        : ['status' => 'Некорректный статус отзыва'];
}
