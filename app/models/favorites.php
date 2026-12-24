<?php

/*
Модель избранного покупателя (таблица user_favorites).
Только SQL через PDO с параметрами; каждая выборка и правка ограничены user_id.
*/

/*
ID товаров избранного, новые сверху. У перенесённых одной пачкой created_at
совпадает — порядок внутри пачки задаёт rowid.
*/
function getFavoriteProductIdsByUser(int $userId): array
{
    $stmt = getDB()->prepare(
        'SELECT product_id
         FROM user_favorites
         WHERE user_id = :user_id
         ORDER BY created_at DESC, rowid DESC'
    );
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->execute();

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/*
Добавляет товар, если он и покупатель существуют и список не заполнен.
Лимит проверяется в самом запросе, чтобы два одновременных добавления
его не превысили. Возвращает false, если строка не появилась.
*/
function addUserFavorite(int $userId, int $productId, int $limit): bool
{
    $stmt = getDB()->prepare(
        'INSERT OR IGNORE INTO user_favorites (user_id, product_id)
         SELECT users.id, products.id
         FROM users
         INNER JOIN products ON products.id = :product_id
         WHERE users.id = :user_id
           AND (SELECT COUNT(*) FROM user_favorites WHERE user_id = :count_user_id) < :limit'
    );
    $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':count_user_id', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->rowCount() > 0;
}

function deleteUserFavorite(int $userId, int $productId): bool
{
    $stmt = getDB()->prepare(
        'DELETE FROM user_favorites WHERE user_id = :user_id AND product_id = :product_id'
    );
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->rowCount() > 0;
}
