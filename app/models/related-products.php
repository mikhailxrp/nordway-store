<?php

/*
Модель сопутствующих товаров (product_related) и кандидатов автоподбора.
Только SQL через PDO с параметрами.
*/

/*
Отмеченные вручную товары в порядке сохранения, включая черновики. Для формы товара.
*/
function getRelatedProductIds(int $productId): array
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT related_product_id
         FROM product_related
         WHERE product_id = :product_id
         ORDER BY sort_order ASC, related_product_id ASC'
    );
    $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
    $stmt->execute();

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/*
Замена списка отмеченных. Вызывается внутри транзакции createProduct/updateProduct.
*/
function saveRelatedProducts(int $productId, array $relatedIds): void
{
    $pdo = getDB();

    $delete = $pdo->prepare('DELETE FROM product_related WHERE product_id = :product_id');
    $delete->bindValue(':product_id', $productId, PDO::PARAM_INT);
    $delete->execute();

    $insert = $pdo->prepare(
        'INSERT INTO product_related (product_id, related_product_id, sort_order)
         VALUES (:product_id, :related_product_id, :sort_order)'
    );

    foreach (array_values($relatedIds) as $sortOrder => $relatedId) {
        $insert->bindValue(':product_id', $productId, PDO::PARAM_INT);
        $insert->bindValue(':related_product_id', (int)$relatedId, PDO::PARAM_INT);
        $insert->bindValue(':sort_order', $sortOrder, PDO::PARAM_INT);
        $insert->execute();
    }
}

/*
Опубликованные товары, отмеченные у любого из $sourceIds: выше те, что отмечены
у большего числа. Сами $sourceIds в выборку не попадают.
Возвращает строки id, category_id.
*/
function findManualRelatedProducts(array $sourceIds): array
{
    $sourceIds = array_values($sourceIds);

    if ($sourceIds === []) {
        return [];
    }

    $pdo          = getDB();
    $placeholders = implode(', ', array_fill(0, count($sourceIds), '?'));
    $stmt         = $pdo->prepare(
        'SELECT products.id, products.category_id
         FROM product_related
         INNER JOIN products ON products.id = product_related.related_product_id
         WHERE product_related.product_id IN (' . $placeholders . ')
           AND product_related.related_product_id NOT IN (' . $placeholders . ')
           AND products.is_published = 1
         GROUP BY products.id, products.category_id
         ORDER BY COUNT(*) DESC, MIN(product_related.sort_order) ASC, products.id ASC'
    );

    foreach (array_merge($sourceIds, $sourceIds) as $index => $id) {
        $stmt->bindValue($index + 1, (int)$id, PDO::PARAM_INT);
    }
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/*
Кандидаты автоподбора: опубликованные товары из категорий, которых нет среди
$sourceIds, с общими назначением и сезоном хотя бы с одним из них.
Порядок: больше общих назначений (по самому близкому товару), «Хит», новизна.
Возвращает строки id, category_id.
*/
function findAutoRelatedProducts(array $sourceIds): array
{
    $sourceIds = array_values($sourceIds);

    if ($sourceIds === []) {
        return [];
    }

    $pdo          = getDB();
    $placeholders = implode(', ', array_fill(0, count($sourceIds), '?'));
    $stmt         = $pdo->prepare(
        'WITH matches AS (
             SELECT candidate.product_id, COUNT(*) AS shared_purposes
             FROM product_purposes AS source
             INNER JOIN product_purposes AS candidate ON candidate.purpose = source.purpose
             WHERE source.product_id IN (' . $placeholders . ')
               AND EXISTS (
                   SELECT 1
                   FROM product_seasons AS source_season
                   INNER JOIN product_seasons AS candidate_season
                           ON candidate_season.season = source_season.season
                   WHERE source_season.product_id = source.product_id
                     AND candidate_season.product_id = candidate.product_id
               )
             GROUP BY source.product_id, candidate.product_id
         )
         SELECT products.id, products.category_id
         FROM matches
         INNER JOIN products ON products.id = matches.product_id
         WHERE products.is_published = 1
           AND products.category_id NOT IN (
               SELECT category_id FROM products WHERE id IN (' . $placeholders . ')
           )
         GROUP BY products.id, products.category_id
         ORDER BY MAX(matches.shared_purposes) DESC, products.is_featured DESC,
                  products.created_at DESC, products.id DESC'
    );

    foreach (array_merge($sourceIds, $sourceIds) as $index => $id) {
        $stmt->bindValue($index + 1, (int)$id, PDO::PARAM_INT);
    }
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
