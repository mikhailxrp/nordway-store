<?php

/*
Модель списка сравнения покупателя (таблица user_compare_items).
Только SQL через PDO с параметрами; каждая выборка и правка ограничены user_id.
*/

function getCompareProductIdsByUser(int $userId): array
{
    $stmt = getDB()->prepare(
        'SELECT product_id
         FROM user_compare_items
         WHERE user_id = :user_id
         ORDER BY sort_order ASC, rowid ASC'
    );
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->execute();

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/*
Добавляет товар в конец списка, если он и покупатель существуют и список
не заполнен. Лимит проверяется в самом запросе, чтобы два одновременных
добавления его не превысили. Возвращает false, если строка не появилась.
*/
function addUserCompareItem(int $userId, int $productId, int $limit): bool
{
    $stmt = getDB()->prepare(
        'INSERT OR IGNORE INTO user_compare_items (user_id, product_id, sort_order)
         SELECT users.id,
                products.id,
                (SELECT COALESCE(MAX(sort_order), -1) + 1 FROM user_compare_items WHERE user_id = :sort_user_id)
         FROM users
         INNER JOIN products ON products.id = :product_id
         WHERE users.id = :user_id
           AND (SELECT COUNT(*) FROM user_compare_items WHERE user_id = :count_user_id) < :limit'
    );
    $stmt->bindValue(':sort_user_id', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':count_user_id', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->rowCount() > 0;
}

function deleteUserCompareItem(int $userId, int $productId): bool
{
    $stmt = getDB()->prepare(
        'DELETE FROM user_compare_items WHERE user_id = :user_id AND product_id = :product_id'
    );
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->rowCount() > 0;
}

function clearUserCompareItems(int $userId): void
{
    $stmt = getDB()->prepare('DELETE FROM user_compare_items WHERE user_id = :user_id');
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->execute();
}
