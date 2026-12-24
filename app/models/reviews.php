<?php

/*
Модель отзывов о товарах (таблица product_reviews).
Только SQL через PDO с параметрами. Функции покупателя ограничены user_id.
*/

/* ── Отзыв покупателя ─────────────────────────────────────── */

function getUserReview(int $userId, int $productId): array|false
{
    $stmt = getDB()->prepare(
        'SELECT id, product_id, user_id, rating, author_name, body, status, created_at, updated_at
         FROM product_reviews
         WHERE user_id = :user_id AND product_id = :product_id'
    );
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/*
Статусы отзывов покупателя: [product_id => status].
*/
function getUserReviewStatuses(int $userId): array
{
    $stmt = getDB()->prepare(
        'SELECT product_id, status FROM product_reviews WHERE user_id = :user_id'
    );
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

/*
Есть ли у покупателя выполненный заказ с этим товаром (в любом варианте).
*/
function hasUserCompletedPurchase(int $userId, int $productId): bool
{
    $stmt = getDB()->prepare(
        'SELECT EXISTS (
            SELECT 1
            FROM order_items
            INNER JOIN orders ON orders.id = order_items.order_id
            WHERE order_items.product_id = :product_id
              AND orders.user_id = :user_id
              AND orders.status = \'completed\'
         )'
    );
    $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->execute();

    return (bool)$stmt->fetchColumn();
}

/*
Создаёт отзыв или обновляет существующий. Любое сохранение отправляет его
на проверку заново. Дата создания при правке не меняется.
*/
function saveUserReview(int $userId, int $productId, array $data): void
{
    $stmt = getDB()->prepare(
        'INSERT INTO product_reviews (product_id, user_id, rating, author_name, body)
         VALUES (:product_id, :user_id, :rating, :author_name, :body)
         ON CONFLICT (product_id, user_id) DO UPDATE SET
             rating      = excluded.rating,
             author_name = excluded.author_name,
             body        = excluded.body,
             status      = \'pending\',
             updated_at  = datetime(\'now\')'
    );
    $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':rating', (int)$data['rating'], PDO::PARAM_INT);
    $stmt->bindValue(':author_name', (string)$data['author_name']);
    $stmt->bindValue(':body', (string)$data['body']);
    $stmt->execute();
}

function deleteUserReview(int $userId, int $productId): bool
{
    $stmt = getDB()->prepare(
        'DELETE FROM product_reviews WHERE user_id = :user_id AND product_id = :product_id'
    );
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->rowCount() > 0;
}

/* ── Модерация ────────────────────────────────────────────── */

/*
Отзывы для админки, новые сверху. $status = null — все.
*/
function getReviewsForModeration(?string $status): array
{
    $stmt = getDB()->prepare(
        'SELECT product_reviews.id, product_reviews.rating, product_reviews.author_name,
                product_reviews.body, product_reviews.status,
                product_reviews.created_at, product_reviews.updated_at,
                products.name AS product_name, products.slug AS product_slug,
                products.is_published AS product_is_published,
                users.email AS user_email
         FROM product_reviews
         INNER JOIN products ON products.id = product_reviews.product_id
         INNER JOIN users ON users.id = product_reviews.user_id
         WHERE :status IS NULL OR product_reviews.status = :status_value
         ORDER BY product_reviews.created_at DESC, product_reviews.id DESC'
    );
    $stmt->bindValue(':status', $status);
    $stmt->bindValue(':status_value', $status);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/*
Число отзывов по статусам: ['pending' => 2, …]. Статусов без отзывов в ответе нет.
*/
function countReviewsByStatus(): array
{
    $stmt = getDB()->query('SELECT status, COUNT(*) FROM product_reviews GROUP BY status');

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_KEY_PAIR));
}

function countPendingReviews(): int
{
    $stmt = getDB()->query('SELECT COUNT(*) FROM product_reviews WHERE status = \'pending\'');

    return (int)$stmt->fetchColumn();
}

function getReviewById(int $id): array|false
{
    $stmt = getDB()->prepare('SELECT id, status, updated_at FROM product_reviews WHERE id = :id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/*
Меняет статус, только если покупатель не правил отзыв после $seenUpdatedAt.
updated_at — время правки покупателем, модерация его не трогает.
*/
function updateReviewStatus(int $id, string $status, string $seenUpdatedAt): bool
{
    $stmt = getDB()->prepare(
        'UPDATE product_reviews
         SET status = :status
         WHERE id = :id AND updated_at = :updated_at'
    );
    $stmt->bindValue(':status', $status);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->bindValue(':updated_at', $seenUpdatedAt);
    $stmt->execute();

    return $stmt->rowCount() > 0;
}

function deleteReview(int $id): void
{
    $stmt = getDB()->prepare('DELETE FROM product_reviews WHERE id = :id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
}

/* ── Витрина: только одобренные отзывы ────────────────────── */

/*
Рейтинги товаров одним запросом: [product_id => ['average' => 4.8, 'count' => 12]].
Товаров без одобренных отзывов в ответе нет.
*/
function getProductRatingsByIds(array $productIds): array
{
    $ids = array_values(array_unique(array_map('intval', $productIds)));

    if ($ids === []) {
        return [];
    }

    $placeholders = implode(', ', array_map(static fn(int $i): string => ':id' . $i, array_keys($ids)));

    $stmt = getDB()->prepare(
        'SELECT product_id, AVG(rating) AS average, COUNT(*) AS reviews_count
         FROM product_reviews
         WHERE status = \'approved\' AND product_id IN (' . $placeholders . ')
         GROUP BY product_id'
    );

    foreach ($ids as $index => $id) {
        $stmt->bindValue(':id' . $index, $id, PDO::PARAM_INT);
    }

    $stmt->execute();
    $ratings = [];

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $ratings[(int)$row['product_id']] = [
            'average' => (float)$row['average'],
            'count'   => (int)$row['reviews_count'],
        ];
    }

    return $ratings;
}

/*
Число одобренных отзывов товара по оценкам: [5 => 8, 4 => 1].
*/
function getProductRatingCounts(int $productId): array
{
    $stmt = getDB()->prepare(
        'SELECT rating, COUNT(*)
         FROM product_reviews
         WHERE product_id = :product_id AND status = \'approved\'
         GROUP BY rating'
    );
    $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
    $stmt->execute();

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_KEY_PAIR));
}

/*
Одобренные отзывы товара, новые сверху. $limit = null — все.
*/
function getApprovedProductReviews(int $productId, ?int $limit): array
{
    $stmt = getDB()->prepare(
        'SELECT rating, author_name, body, created_at
         FROM product_reviews
         WHERE product_id = :product_id AND status = \'approved\'
         ORDER BY created_at DESC, id DESC
         LIMIT :limit'
    );
    $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
    // В SQLite LIMIT -1 — без ограничения.
    $stmt->bindValue(':limit', $limit ?? -1, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
