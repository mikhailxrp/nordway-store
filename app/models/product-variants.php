<?php

/*
Модель вариантов (модификаций) товаров (product_variants).
Только SQL через PDO с именованными параметрами.
*/

function getProductVariants(int $productId): array
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT id, product_id, size_label, color_name, color_hex, sku,
                price, old_price, weight_g, volume_l, is_active, sort_order,
                created_at, updated_at
         FROM product_variants
         WHERE product_id = :product_id
         ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute([':product_id' => $productId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getActiveProductVariants(int $productId): array
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT id, product_id, size_label, color_name, color_hex, sku,
                price, old_price, weight_g, volume_l, is_active, sort_order,
                created_at, updated_at
         FROM product_variants
         WHERE product_id = :product_id AND is_active = 1
         ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute([':product_id' => $productId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getProductVariantById(int $id): array|false
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT id, product_id, size_label, color_name, color_hex, sku,
                price, old_price, weight_g, volume_l, is_active, sort_order,
                created_at, updated_at
         FROM product_variants
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getProductVariantBySku(string $sku): array|false
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT id, product_id, sku
         FROM product_variants
         WHERE sku = :sku
         LIMIT 1'
    );
    $stmt->execute([':sku' => $sku]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function countProductVariants(int $productId): int
{
    $pdo  = getDB();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM product_variants WHERE product_id = :product_id');
    $stmt->execute([':product_id' => $productId]);

    return (int)$stmt->fetchColumn();
}

function hasActiveProductVariants(int $productId): bool
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT 1
         FROM product_variants
         WHERE product_id = :product_id AND is_active = 1
         LIMIT 1'
    );
    $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchColumn() !== false;
}

function getActiveProductVariantsByIds(array $ids): array
{
    $cleanIds = [];
    foreach ($ids as $id) {
        $intId = (int)$id;
        if ($intId > 0) {
            $cleanIds[$intId] = $intId;
        }
    }

    if ($cleanIds === []) {
        return [];
    }

    $pdo          = getDB();
    $placeholders = [];
    $params       = [];
    $index        = 0;

    foreach ($cleanIds as $intId) {
        $key            = ':id_' . $index;
        $placeholders[] = $key;
        $params[$key]   = $intId;
        $index++;
    }

    $stmt = $pdo->prepare(
        'SELECT id, product_id, size_label, color_name, color_hex, sku,
                price, old_price, weight_g, volume_l, is_active, sort_order
         FROM product_variants
         WHERE is_active = 1
           AND id IN (' . implode(', ', $placeholders) . ')'
    );

    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_INT);
    }

    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $byId = [];
    foreach ($rows as $row) {
        $byId[(int)$row['id']] = $row;
    }

    return $byId;
}

function getFirstActiveVariantsByProductIds(array $productIds): array
{
    $cleanIds = [];
    foreach ($productIds as $id) {
        $intId = (int)$id;
        if ($intId > 0) {
            $cleanIds[$intId] = $intId;
        }
    }

    if ($cleanIds === []) {
        return [];
    }

    $pdo          = getDB();
    $placeholders = [];
    $params       = [];
    $index        = 0;

    foreach ($cleanIds as $intId) {
        $key            = ':pid_' . $index;
        $placeholders[] = $key;
        $params[$key]   = $intId;
        $index++;
    }

    $stmt = $pdo->prepare(
        'SELECT id, product_id, size_label, color_name, color_hex, sku,
                price, old_price, weight_g, volume_l, is_active, sort_order
         FROM product_variants
         WHERE is_active = 1
           AND product_id IN (' . implode(', ', $placeholders) . ')
         ORDER BY product_id ASC, sort_order ASC, id ASC'
    );

    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_INT);
    }

    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $byProductId = [];
    foreach ($rows as $row) {
        $pid = (int)$row['product_id'];
        if (!isset($byProductId[$pid])) {
            $byProductId[$pid] = $row;
        }
    }

    return $byProductId;
}

/*
Проверяет, занят ли артикул другим вариантом или товаром.
При редактировании товара $excludeProductId позволяет не считать занятыми
текущие варианты этого же товара (их полная уникальность проверяется валидатором).
*/
function isVariantSkuTaken(string $sku, int $excludeVariantId = 0, int $excludeProductId = 0): bool
{
    $pdo = getDB();

    $variantStmt = $pdo->prepare(
        'SELECT 1
         FROM product_variants
         WHERE sku = :sku
           AND (:exclude_id = 0 OR id != :exclude_id)
           AND (:exclude_product_id = 0 OR product_id != :exclude_product_id)
         LIMIT 1'
    );
    $variantStmt->bindValue(':sku', $sku);
    $variantStmt->bindValue(':exclude_id', $excludeVariantId, PDO::PARAM_INT);
    $variantStmt->bindValue(':exclude_product_id', $excludeProductId, PDO::PARAM_INT);
    $variantStmt->execute();

    if ($variantStmt->fetchColumn() !== false) {
        return true;
    }

    $productStmt = $pdo->prepare(
        'SELECT 1
         FROM products
         WHERE sku = :sku
           AND (:exclude_product_id = 0 OR id != :exclude_product_id)
         LIMIT 1'
    );
    $productStmt->bindValue(':sku', $sku);
    $productStmt->bindValue(':exclude_product_id', $excludeProductId, PDO::PARAM_INT);
    $productStmt->execute();

    return $productStmt->fetchColumn() !== false;
}

/*
Сохраняет полный набор вариантов товара в одной транзакции (включается во внешнюю,
если она уже открыта): обновляет принадлежащие товару ID, удаляет отсутствующие,
создаёт новые и синхронизирует базовую цену товара с минимальной активной.
*/
function saveProductVariants(int $productId, array $rows): void
{
    $pdo                = getDB();
    $startedTransaction = !$pdo->inTransaction();

    if ($startedTransaction) {
        $pdo->beginTransaction();
    }

    try {
        $existingStmt = $pdo->prepare(
            'SELECT id FROM product_variants WHERE product_id = :product_id'
        );
        $existingStmt->execute([':product_id' => $productId]);
        $existingIds = array_map('intval', $existingStmt->fetchAll(PDO::FETCH_COLUMN));
        $existingMap = array_flip($existingIds);

        $keptIds        = [];
        $normalizedRows = [];

        foreach (array_values($rows) as $sortOrder => $row) {
            $incomingId = isset($row['id']) ? (int)$row['id'] : 0;
            $validId    = ($incomingId > 0 && isset($existingMap[$incomingId]) && !isset($keptIds[$incomingId]))
                ? $incomingId
                : 0;

            if ($validId > 0) {
                $keptIds[$validId] = true;
            }

            $normalizedRows[] = [
                'id'         => $validId,
                'size_label' => (string)($row['size_label'] ?? ''),
                'color_name' => (string)($row['color_name'] ?? ''),
                'color_hex'  => (string)($row['color_hex'] ?? ''),
                'sku'        => (string)($row['sku'] ?? ''),
                'price'      => (int)$row['price'],
                'old_price'  => isset($row['old_price']) && $row['old_price'] !== '' && $row['old_price'] !== null
                    ? (int)$row['old_price']
                    : null,
                'weight_g'   => isset($row['weight_g']) && $row['weight_g'] !== '' && $row['weight_g'] !== null
                    ? (int)$row['weight_g']
                    : null,
                'volume_l'   => isset($row['volume_l']) && $row['volume_l'] !== '' && $row['volume_l'] !== null
                    ? (int)$row['volume_l']
                    : null,
                'is_active'  => (int)($row['is_active'] ?? 1) === 1 ? 1 : 0,
                'sort_order' => $sortOrder,
            ];
        }

        // Удалить варианты, убранные из формы.
        $idsToDelete = array_values(array_diff($existingIds, array_keys($keptIds)));
        if ($idsToDelete !== []) {
            $deleteStmt = $pdo->prepare(
                'DELETE FROM product_variants WHERE id = :id AND product_id = :product_id'
            );
            foreach ($idsToDelete as $deleteId) {
                $deleteStmt->bindValue(':id', $deleteId, PDO::PARAM_INT);
                $deleteStmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
                $deleteStmt->execute();
            }
        }

        // Временно освободить уникальные ключи у обновляемых строк, чтобы обмен SKU или пар не падал.
        if ($keptIds !== []) {
            $tempStmt = $pdo->prepare(
                'UPDATE product_variants
                 SET sku = :tmp_sku,
                     size_label = :tmp_size,
                     color_name = :tmp_color
                 WHERE id = :id AND product_id = :product_id'
            );
            foreach (array_keys($keptIds) as $keptId) {
                $token = '__tmp_' . $productId . '_' . $keptId . '_' . bin2hex(random_bytes(4));
                $tempStmt->bindValue(':tmp_sku', $token);
                $tempStmt->bindValue(':tmp_size', $token);
                $tempStmt->bindValue(':tmp_color', $token);
                $tempStmt->bindValue(':id', $keptId, PDO::PARAM_INT);
                $tempStmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
                $tempStmt->execute();
            }
        }

        $updateStmt = $pdo->prepare(
            'UPDATE product_variants
             SET size_label = :size_label,
                 color_name = :color_name,
                 color_hex = :color_hex,
                 sku = :sku,
                 price = :price,
                 old_price = :old_price,
                 weight_g = :weight_g,
                 volume_l = :volume_l,
                 is_active = :is_active,
                 sort_order = :sort_order,
                 updated_at = datetime(\'now\')
             WHERE id = :id AND product_id = :product_id'
        );

        $insertStmt = $pdo->prepare(
            'INSERT INTO product_variants (
                product_id, size_label, color_name, color_hex, sku,
                price, old_price, weight_g, volume_l, is_active, sort_order,
                created_at, updated_at
             ) VALUES (
                :product_id, :size_label, :color_name, :color_hex, :sku,
                :price, :old_price, :weight_g, :volume_l, :is_active, :sort_order,
                datetime(\'now\'), datetime(\'now\')
             )'
        );

        foreach ($normalizedRows as $row) {
            if ($row['id'] > 0) {
                bindProductVariantParams($updateStmt, $productId, $row);
                $updateStmt->bindValue(':id', $row['id'], PDO::PARAM_INT);
                $updateStmt->execute();
            } else {
                bindProductVariantParams($insertStmt, $productId, $row);
                $insertStmt->execute();
            }
        }

        syncProductPriceFromVariants($productId);

        if ($startedTransaction) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        if ($startedTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function bindProductVariantParams(PDOStatement $stmt, int $productId, array $row): void
{
    $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
    $stmt->bindValue(':size_label', $row['size_label']);
    $stmt->bindValue(':color_name', $row['color_name']);
    $stmt->bindValue(':color_hex', $row['color_hex']);
    $stmt->bindValue(':sku', $row['sku']);
    $stmt->bindValue(':price', (int)$row['price'], PDO::PARAM_INT);
    $stmt->bindValue(':old_price', $row['old_price'], $row['old_price'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(':weight_g', $row['weight_g'], $row['weight_g'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(':volume_l', $row['volume_l'], $row['volume_l'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(':is_active', (int)$row['is_active'], PDO::PARAM_INT);
    $stmt->bindValue(':sort_order', (int)$row['sort_order'], PDO::PARAM_INT);
}

/*
Если у товара есть активные варианты, перезаписывает products.price и old_price
минимальной ценой активного варианта.
*/
function syncProductPriceFromVariants(int $productId): void
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT price, old_price
         FROM product_variants
         WHERE product_id = :product_id AND is_active = 1
         ORDER BY price ASC, sort_order ASC, id ASC
         LIMIT 1'
    );
    $stmt->execute([':product_id' => $productId]);
    $cheapest = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($cheapest === false) {
        return;
    }

    $updateStmt = $pdo->prepare(
        'UPDATE products
         SET price = :price,
             old_price = :old_price,
             updated_at = datetime(\'now\')
         WHERE id = :id'
    );
    $updateStmt->bindValue(':price', (int)$cheapest['price'], PDO::PARAM_INT);
    $updateStmt->bindValue(
        ':old_price',
        $cheapest['old_price'] !== null ? (int)$cheapest['old_price'] : null,
        $cheapest['old_price'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT
    );
    $updateStmt->bindValue(':id', $productId, PDO::PARAM_INT);
    $updateStmt->execute();
}

function formatVariantLabel(string $sizeLabel, string $colorName): string
{
    $parts = [];

    if ($sizeLabel !== '') {
        $parts[] = $sizeLabel;
    }

    if ($colorName !== '') {
        $parts[] = $colorName;
    }

    return implode(' / ', $parts);
}
