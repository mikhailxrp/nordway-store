<?php

/*
Право покупателя на отзыв. Одно правило для формы, сохранения
и ссылок на странице заказа и товара.
*/

require_once ROOT . 'config/reviews.php';
require_once ROOT . 'app/models/reviews.php';

/*
Новый отзыв — только на опубликованный товар из выполненного заказа.
Свой существующий отзыв можно менять и удалять всегда.
*/
function canUserReviewProduct(int $userId, array $product, bool $hasReview): bool
{
    if ($userId <= 0) {
        return false;
    }

    if ($hasReview) {
        return true;
    }

    return !empty($product['is_published'])
        && hasUserCompletedPurchase($userId, (int)$product['id']);
}

/*
Фильтр списка /admin/reviews: статус или 'all'. Всё незнакомое — 'pending'.
*/
function normalizeReviewFilter(mixed $value): string
{
    $filter = is_string($value) ? $value : '';

    return $filter === 'all' || array_key_exists($filter, REVIEW_STATUSES) ? $filter : 'pending';
}

/*
Добавляет карточкам товаров ключ 'rating' (['average', 'count'] или null).
Один запрос на весь список.
*/
function attachProductRatings(array $products): array
{
    $ratings = getProductRatingsByIds(array_column($products, 'id'));

    foreach ($products as &$product) {
        $product['rating'] = $ratings[(int)$product['id']] ?? null;
    }
    unset($product);

    return $products;
}
