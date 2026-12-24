<?php

/*
Модель товаров каталога, их галереи (product_images) и признаков (product_seasons, product_purposes).
Только SQL через PDO с именованными параметрами.
*/

require_once ROOT . 'config/catalog.php';
require_once ROOT . 'app/models/product-variants.php';
require_once ROOT . 'app/models/related-products.php';

function getAllProducts(): array
{
    $pdo  = getDB();
    $stmt = $pdo->query(
        'SELECT products.id, products.category_id, products.name, products.slug, products.sku,
                products.price, products.old_price, products.weight_g, products.is_published,
                products.is_featured, products.created_at, products.updated_at,
                categories.name AS category_name,
                (
                    SELECT files.variants
                    FROM product_images
                    INNER JOIN files ON files.id = product_images.file_id
                    WHERE product_images.product_id = products.id
                    ORDER BY product_images.sort_order ASC, product_images.id ASC
                    LIMIT 1
                ) AS cover_variants,
                (
                    SELECT COUNT(*)
                    FROM product_variants
                    WHERE product_variants.product_id = products.id
                ) AS variants_count
         FROM products
         INNER JOIN categories ON categories.id = products.category_id
         ORDER BY products.created_at DESC, products.id DESC'
    );

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getPublishedProducts(?int $categoryId = null): array
{
    $pdo    = getDB();
    $where  = 'WHERE products.is_published = 1';
    $params = [];

    if ($categoryId !== null) {
        $where                 .= ' AND products.category_id = :category_id';
        $params[':category_id'] = $categoryId;
    }

    $stmt = $pdo->prepare(
        'SELECT products.id, products.category_id, products.name, products.slug, products.sku,
                products.short_description, products.price, products.old_price,
                products.weight_g, products.volume_l, products.material,
                products.waterproof_mm, products.duration_days, products.is_featured,
                categories.name AS category_name, categories.slug AS category_slug,
                (
                    SELECT files.variants
                    FROM product_images
                    INNER JOIN files ON files.id = product_images.file_id
                    WHERE product_images.product_id = products.id
                    ORDER BY product_images.sort_order ASC, product_images.id ASC
                    LIMIT 1
                ) AS cover_variants,
                EXISTS (
                    SELECT 1
                    FROM product_variants
                    WHERE product_variants.product_id = products.id
                      AND product_variants.is_active = 1
                ) AS has_variants
         FROM products
         INNER JOIN categories ON categories.id = products.category_id
         ' . $where . '
         ORDER BY products.created_at DESC, products.id DESC'
    );
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/*
Собирает WHERE и типизированные PDO-параметры для выборки опубликованных товаров.
Все ключи фильтров и значения справочников проходят через белые списки.
*/
function buildPublishedProductsFilter(array $filters): array
{
    $conditions = ['products.is_published = 1'];
    $params     = [];

    $categoryId = isset($filters['category_id']) ? (int)$filters['category_id'] : 0;
    if ($categoryId > 0) {
        $conditions[]           = 'products.category_id = :category_id';
        $params[':category_id'] = ['value' => $categoryId, 'type' => PDO::PARAM_INT];
    }

    $priceMax = isset($filters['price_max']) ? (int)$filters['price_max'] : 0;
    if ($priceMax > 0) {
        $conditions[]         = 'products.price <= :price_max';
        $params[':price_max'] = ['value' => $priceMax, 'type' => PDO::PARAM_INT];
    }

    $weightMax = isset($filters['weight_max']) ? (int)$filters['weight_max'] : 0;
    if ($weightMax > 0) {
        $conditions[]          = 'products.weight_g IS NOT NULL AND products.weight_g <= :weight_max';
        $params[':weight_max'] = ['value' => $weightMax, 'type' => PDO::PARAM_INT];
    }

    $volumeMax = isset($filters['volume_max']) ? (int)$filters['volume_max'] : 0;
    if ($volumeMax > 0) {
        $conditions[]          = 'products.volume_l IS NOT NULL AND products.volume_l <= :volume_max';
        $params[':volume_max'] = ['value' => $volumeMax, 'type' => PDO::PARAM_INT];
    }

    $allowedSeasons = array_keys(PRODUCT_SEASONS);
    $seasons        = [];
    if (isset($filters['seasons']) && is_array($filters['seasons'])) {
        foreach ($filters['seasons'] as $season) {
            if (is_string($season) && in_array($season, $allowedSeasons, true)) {
                $seasons[$season] = $season;
            }
        }
    }

    if ($seasons !== []) {
        $placeholders = [];
        $index        = 0;
        foreach ($seasons as $season) {
            $key            = ':season_' . $index;
            $placeholders[] = $key;
            $params[$key]   = ['value' => $season, 'type' => PDO::PARAM_STR];
            $index++;
        }
        $conditions[] = 'EXISTS (SELECT 1 FROM product_seasons ps WHERE ps.product_id = products.id AND ps.season IN ('
            . implode(', ', $placeholders) . '))';
    }

    $allowedPurposes = array_keys(PRODUCT_PURPOSES);
    $purposes        = [];
    if (isset($filters['purposes']) && is_array($filters['purposes'])) {
        foreach ($filters['purposes'] as $purpose) {
            if (is_string($purpose) && in_array($purpose, $allowedPurposes, true)) {
                $purposes[$purpose] = $purpose;
            }
        }
    }

    if ($purposes !== []) {
        $placeholders = [];
        $index        = 0;
        foreach ($purposes as $purpose) {
            $key            = ':purpose_' . $index;
            $placeholders[] = $key;
            $params[$key]   = ['value' => $purpose, 'type' => PDO::PARAM_STR];
            $index++;
        }
        $conditions[] = 'EXISTS (SELECT 1 FROM product_purposes pp WHERE pp.product_id = products.id AND pp.purpose IN ('
            . implode(', ', $placeholders) . '))';
    }

    $rawQuery = isset($filters['q']) && is_string($filters['q']) ? trim($filters['q']) : '';
    if ($rawQuery !== '') {
        $normalizedQuery = preg_replace('/\s+/u', ' ', $rawQuery) ?? $rawQuery;
        if (mb_strlen($normalizedQuery, 'UTF-8') > 100) {
            $normalizedQuery = trim(mb_substr($normalizedQuery, 0, 100, 'UTF-8'));
        }

        if (mb_strlen($normalizedQuery, 'UTF-8') >= 2) {
            $words = preg_split('/\s+/u', $normalizedQuery, -1, PREG_SPLIT_NO_EMPTY) ?: [];

            foreach ($words as $wordIndex => $word) {
                $wordLower = mb_strtolower($word, 'UTF-8');
                $escaped   = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $wordLower);
                $pattern   = '%' . $escaped . '%';

                $nameKey = ':q_' . $wordIndex . '_name';
                $skuKey  = ':q_' . $wordIndex . '_sku';
                $descKey = ':q_' . $wordIndex . '_desc';
                $catKey  = ':q_' . $wordIndex . '_cat';
                $varKey  = ':q_' . $wordIndex . '_vsku';

                $params[$nameKey] = ['value' => $pattern, 'type' => PDO::PARAM_STR];
                $params[$skuKey]  = ['value' => $pattern, 'type' => PDO::PARAM_STR];
                $params[$descKey] = ['value' => $pattern, 'type' => PDO::PARAM_STR];
                $params[$catKey]  = ['value' => $pattern, 'type' => PDO::PARAM_STR];
                $params[$varKey]  = ['value' => $pattern, 'type' => PDO::PARAM_STR];

                $conditions[] = "(
                    nw_lower(products.name) LIKE {$nameKey} ESCAPE '\\'
                    OR nw_lower(products.sku) LIKE {$skuKey} ESCAPE '\\'
                    OR nw_lower(products.short_description) LIKE {$descKey} ESCAPE '\\'
                    OR nw_lower(categories.name) LIKE {$catKey} ESCAPE '\\'
                    OR EXISTS (
                        SELECT 1
                        FROM product_variants pv
                        WHERE pv.product_id = products.id
                          AND pv.is_active = 1
                          AND nw_lower(pv.sku) LIKE {$varKey} ESCAPE '\\'
                    )
                )";
            }
        }
    }

    return [
        'where'  => 'WHERE ' . implode(' AND ', $conditions),
        'params' => $params,
    ];
}

function findPublishedProducts(array $filters, int $limit, int $offset): array
{
    $pdo    = getDB();
    $filter = buildPublishedProductsFilter($filters);

    $sortKey = is_string($filters['sort'] ?? null) ? $filters['sort'] : 'new';
    $orderBy = CATALOG_SORTS[$sortKey]['order_by'] ?? CATALOG_SORTS['new']['order_by'];

    $stmt = $pdo->prepare(
        'SELECT products.id, products.category_id, products.name, products.slug, products.sku,
                products.short_description, products.price, products.old_price,
                products.weight_g, products.volume_l, products.material,
                products.waterproof_mm, products.duration_days, products.is_featured,
                categories.name AS category_name, categories.slug AS category_slug,
                (
                    SELECT files.variants
                    FROM product_images
                    INNER JOIN files ON files.id = product_images.file_id
                    WHERE product_images.product_id = products.id
                    ORDER BY product_images.sort_order ASC, product_images.id ASC
                    LIMIT 1
                ) AS cover_variants,
                EXISTS (
                    SELECT 1
                    FROM product_variants
                    WHERE product_variants.product_id = products.id
                      AND product_variants.is_active = 1
                ) AS has_variants
         FROM products
         INNER JOIN categories ON categories.id = products.category_id
         ' . $filter['where'] . '
         ORDER BY ' . $orderBy . '
         LIMIT :limit OFFSET :offset'
    );

    foreach ($filter['params'] as $key => $param) {
        $stmt->bindValue($key, $param['value'], $param['type']);
    }

    $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
    $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function countFilteredPublishedProducts(array $filters): int
{
    $pdo    = getDB();
    $filter = buildPublishedProductsFilter($filters);

    $stmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM products
         INNER JOIN categories ON categories.id = products.category_id
         ' . $filter['where']
    );

    foreach ($filter['params'] as $key => $param) {
        $stmt->bindValue($key, $param['value'], $param['type']);
    }

    $stmt->execute();

    return (int)$stmt->fetchColumn();
}

function getPublishedPriceWeightBounds(?int $categoryId = null): array
{
    $pdo    = getDB();
    $where  = 'WHERE is_published = 1';
    $params = [];

    if ($categoryId !== null && $categoryId > 0) {
        $where                 .= ' AND category_id = :category_id';
        $params[':category_id'] = $categoryId;
    }

    $stmt = $pdo->prepare(
        'SELECT MIN(price) AS min_price,
                MAX(price) AS max_price,
                MIN(weight_g) AS min_weight_g,
                MAX(weight_g) AS max_weight_g,
                MIN(volume_l) AS min_volume_l,
                MAX(volume_l) AS max_volume_l
         FROM products
         ' . $where
    );

    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_INT);
    }

    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row === false) {
        return [
            'min_price'    => null,
            'max_price'    => null,
            'min_weight_g' => null,
            'max_weight_g' => null,
            'min_volume_l' => null,
            'max_volume_l' => null,
        ];
    }

    return [
        'min_price'    => $row['min_price'] !== null ? (int)$row['min_price'] : null,
        'max_price'    => $row['max_price'] !== null ? (int)$row['max_price'] : null,
        'min_weight_g' => $row['min_weight_g'] !== null ? (int)$row['min_weight_g'] : null,
        'max_weight_g' => $row['max_weight_g'] !== null ? (int)$row['max_weight_g'] : null,
        'min_volume_l' => $row['min_volume_l'] !== null ? (int)$row['min_volume_l'] : null,
        'max_volume_l' => $row['max_volume_l'] !== null ? (int)$row['max_volume_l'] : null,
    ];
}

function getFeaturedProducts(int $limit = 4): array
{
    $pdo = getDB();

    $baseSql = 'SELECT products.id, products.category_id, products.name, products.slug, products.sku,
                       products.short_description, products.price, products.old_price,
                       products.weight_g, products.volume_l, products.material,
                       products.waterproof_mm, products.duration_days, products.is_featured,
                       categories.name AS category_name, categories.slug AS category_slug,
                       (
                           SELECT files.variants
                           FROM product_images
                           INNER JOIN files ON files.id = product_images.file_id
                           WHERE product_images.product_id = products.id
                           ORDER BY product_images.sort_order ASC, product_images.id ASC
                           LIMIT 1
                       ) AS cover_variants,
                       EXISTS (
                           SELECT 1
                           FROM product_variants
                           WHERE product_variants.product_id = products.id
                             AND product_variants.is_active = 1
                       ) AS has_variants
                FROM products
                INNER JOIN categories ON categories.id = products.category_id';

    $featuredStmt = $pdo->prepare(
        $baseSql . '
         WHERE products.is_published = 1 AND products.is_featured = 1
         ORDER BY products.created_at DESC, products.id DESC
         LIMIT :limit'
    );
    $featuredStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $featuredStmt->execute();
    $rows = $featuredStmt->fetchAll(PDO::FETCH_ASSOC);

    if ($rows !== []) {
        return $rows;
    }

    $fallbackStmt = $pdo->prepare(
        $baseSql . '
         WHERE products.is_published = 1
         ORDER BY products.created_at DESC, products.id DESC
         LIMIT :limit'
    );
    $fallbackStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $fallbackStmt->execute();

    return $fallbackStmt->fetchAll(PDO::FETCH_ASSOC);
}

function countAllProducts(): int
{
    $pdo = getDB();

    return (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
}

function countPublishedProducts(): int
{
    $pdo = getDB();

    return (int)$pdo->query('SELECT COUNT(*) FROM products WHERE is_published = 1')->fetchColumn();
}

function getProductById(int $id): array|false
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT products.*, categories.name AS category_name, categories.slug AS category_slug
         FROM products
         INNER JOIN categories ON categories.id = products.category_id
         WHERE products.id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getProductBySlug(string $slug): array|false
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT products.*, categories.name AS category_name, categories.slug AS category_slug
         FROM products
         INNER JOIN categories ON categories.id = products.category_id
         WHERE products.slug = :slug
         LIMIT 1'
    );
    $stmt->execute([':slug' => $slug]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getPublishedProductBySlug(string $slug): array|false
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT products.*, categories.name AS category_name, categories.slug AS category_slug
         FROM products
         INNER JOIN categories ON categories.id = products.category_id
         WHERE products.slug = :slug AND products.is_published = 1
         LIMIT 1'
    );
    $stmt->execute([':slug' => $slug]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getPublishedProductById(int $id): array|false
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT products.id, products.name, products.slug, products.sku,
                products.price, products.old_price, products.weight_g, products.is_published
         FROM products
         WHERE products.id = :id AND products.is_published = 1
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getPublishedProductsByIds(array $ids): array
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
        'SELECT products.id, products.category_id, products.name, products.slug, products.sku,
                products.price, products.old_price, products.weight_g, products.volume_l,
                products.material, products.waterproof_mm, products.duration_days,
                products.is_featured,
                categories.name AS category_name, categories.slug AS category_slug,
                (
                    SELECT files.variants
                    FROM product_images
                    INNER JOIN files ON files.id = product_images.file_id
                    WHERE product_images.product_id = products.id
                    ORDER BY product_images.sort_order ASC, product_images.id ASC
                    LIMIT 1
                ) AS cover_variants,
                EXISTS (
                    SELECT 1
                    FROM product_variants
                    WHERE product_variants.product_id = products.id
                      AND product_variants.is_active = 1
                ) AS has_variants
         FROM products
         INNER JOIN categories ON categories.id = products.category_id
         WHERE products.is_published = 1
           AND products.id IN (' . implode(', ', $placeholders) . ')'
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

/*
Оставляет из списка ID только товары, которые есть в базе (по умолчанию —
только опубликованные). Порядок сохраняется.
*/
function filterAvailableProductIds(array $ids, bool $onlyPublished = true): array
{
    $cleanIds = array_values(array_unique(array_map('intval', $ids)));
    if ($cleanIds === []) {
        return [];
    }

    $placeholders = implode(', ', array_fill(0, count($cleanIds), '?'));
    $stmt         = getDB()->prepare(
        'SELECT id FROM products WHERE id IN (' . $placeholders . ')'
        . ($onlyPublished ? ' AND is_published = 1' : '')
    );

    foreach ($cleanIds as $index => $id) {
        $stmt->bindValue($index + 1, $id, PDO::PARAM_INT);
    }
    $stmt->execute();

    $foundIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

    return array_values(array_intersect($cleanIds, $foundIds));
}

function getProductBySku(string $sku): array|false
{
    $pdo  = getDB();
    $stmt = $pdo->prepare('SELECT * FROM products WHERE sku = :sku LIMIT 1');
    $stmt->execute([':sku' => $sku]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function isProductSlugTaken(string $slug, int $excludeId = 0): bool
{
    $existing = getProductBySlug($slug);

    return $existing !== false && (int)$existing['id'] !== $excludeId;
}

function isProductSkuTaken(string $sku, int $excludeId = 0, bool $excludeOwnVariants = false): bool
{
    $existing = getProductBySku($sku);

    if ($existing !== false && (int)$existing['id'] !== $excludeId) {
        return true;
    }

    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT 1
         FROM product_variants
         WHERE sku = :sku
           AND (:exclude_own = 0 OR product_id != :exclude_id)
         LIMIT 1'
    );
    $stmt->bindValue(':sku', $sku);
    $stmt->bindValue(':exclude_own', ($excludeOwnVariants && $excludeId > 0) ? 1 : 0, PDO::PARAM_INT);
    $stmt->bindValue(':exclude_id', $excludeId, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchColumn() !== false;
}

// $relatedIds = null — сопутствующие товары не трогаются.
function createProduct(
    array $data,
    array $seasons = [],
    array $purposes = [],
    ?array $variants = null,
    ?array $relatedIds = null
): int {
    $pdo                = getDB();
    $startedTransaction = !$pdo->inTransaction();

    if ($startedTransaction) {
        $pdo->beginTransaction();
    }

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO products (
                category_id, name, slug, sku, short_description, description,
                price, old_price, weight_g, volume_l, material, waterproof_mm,
                duration_days, is_published, is_featured, created_at, updated_at
             ) VALUES (
                :category_id, :name, :slug, :sku, :short_description, :description,
                :price, :old_price, :weight_g, :volume_l, :material, :waterproof_mm,
                :duration_days, :is_published, :is_featured, datetime(\'now\'), datetime(\'now\')
             )'
        );

        bindProductParams($stmt, $data);
        $stmt->execute();

        $productId = (int)$pdo->lastInsertId();
        saveProductAttributes($productId, $seasons, $purposes);

        if ($variants !== null) {
            saveProductVariants($productId, $variants);
        }

        if ($relatedIds !== null) {
            saveRelatedProducts($productId, $relatedIds);
        }

        if ($startedTransaction) {
            $pdo->commit();
        }

        return $productId;
    } catch (Throwable $e) {
        if ($startedTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function updateProduct(
    int $id,
    array $data,
    ?array $seasons = null,
    ?array $purposes = null,
    ?array $variants = null,
    ?array $relatedIds = null
): void {
    $pdo                = getDB();
    $startedTransaction = !$pdo->inTransaction();

    if ($startedTransaction) {
        $pdo->beginTransaction();
    }

    try {
        $stmt = $pdo->prepare(
            'UPDATE products
             SET category_id = :category_id,
                 name = :name,
                 slug = :slug,
                 sku = :sku,
                 short_description = :short_description,
                 description = :description,
                 price = :price,
                 old_price = :old_price,
                 weight_g = :weight_g,
                 volume_l = :volume_l,
                 material = :material,
                 waterproof_mm = :waterproof_mm,
                 duration_days = :duration_days,
                 is_published = :is_published,
                 is_featured = :is_featured,
                 updated_at = datetime(\'now\')
             WHERE id = :id'
        );

        bindProductParams($stmt, $data);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        if ($seasons !== null || $purposes !== null) {
            saveProductAttributes($id, $seasons ?? [], $purposes ?? []);
        }

        if ($variants !== null) {
            saveProductVariants($id, $variants);
        }

        if ($relatedIds !== null) {
            saveRelatedProducts($id, $relatedIds);
        }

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

function bindProductParams(PDOStatement $stmt, array $data): void
{
    $stmt->bindValue(':category_id', (int)$data['category_id'], PDO::PARAM_INT);
    $stmt->bindValue(':name', (string)$data['name']);
    $stmt->bindValue(':slug', (string)$data['slug']);
    $stmt->bindValue(':sku', (string)$data['sku']);
    $stmt->bindValue(':short_description', (string)$data['short_description']);
    $stmt->bindValue(':description', (string)$data['description']);
    $stmt->bindValue(':price', (int)$data['price'], PDO::PARAM_INT);
    $stmt->bindValue(':old_price', $data['old_price'], $data['old_price'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(':weight_g', $data['weight_g'], $data['weight_g'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(':volume_l', $data['volume_l'], $data['volume_l'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(':material', (string)$data['material']);
    $stmt->bindValue(':waterproof_mm', $data['waterproof_mm'], $data['waterproof_mm'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(':duration_days', (string)$data['duration_days']);
    $stmt->bindValue(':is_published', (int)$data['is_published'], PDO::PARAM_INT);
    $stmt->bindValue(':is_featured', (int)($data['is_featured'] ?? 0), PDO::PARAM_INT);
}

function deleteProduct(int $id): void
{
    $pdo  = getDB();
    $stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
    $stmt->execute([':id' => $id]);
}

/* ── Признаки товара: сезонность и назначение ─────────────────── */

function getProductSeasons(int $productId): array
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT season
         FROM product_seasons
         WHERE product_id = :product_id
         ORDER BY season ASC'
    );
    $stmt->execute([':product_id' => $productId]);

    return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function getProductPurposes(int $productId): array
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT purpose
         FROM product_purposes
         WHERE product_id = :product_id
         ORDER BY purpose ASC'
    );
    $stmt->execute([':product_id' => $productId]);

    return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function getProductSeasonsByIds(array $productIds): array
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
        'SELECT product_id, season
         FROM product_seasons
         WHERE product_id IN (' . implode(', ', $placeholders) . ')
         ORDER BY product_id ASC, season ASC'
    );

    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_INT);
    }

    $stmt->execute();

    $byProduct = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $pid               = (int)$row['product_id'];
        $byProduct[$pid][] = (string)$row['season'];
    }

    return $byProduct;
}

function getProductPurposesByIds(array $productIds): array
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
        'SELECT product_id, purpose
         FROM product_purposes
         WHERE product_id IN (' . implode(', ', $placeholders) . ')
         ORDER BY product_id ASC, purpose ASC'
    );

    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_INT);
    }

    $stmt->execute();

    $byProduct = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $pid               = (int)$row['product_id'];
        $byProduct[$pid][] = (string)$row['purpose'];
    }

    return $byProduct;
}

function saveProductAttributes(int $productId, array $seasons, array $purposes): void
{
    $allowedSeasons  = array_keys(PRODUCT_SEASONS);
    $allowedPurposes = array_keys(PRODUCT_PURPOSES);

    $cleanSeasons = [];
    foreach ($seasons as $season) {
        if (is_string($season) && in_array($season, $allowedSeasons, true)) {
            $cleanSeasons[$season] = $season;
        }
    }

    $cleanPurposes = [];
    foreach ($purposes as $purpose) {
        if (is_string($purpose) && in_array($purpose, $allowedPurposes, true)) {
            $cleanPurposes[$purpose] = $purpose;
        }
    }

    $pdo                = getDB();
    $startedTransaction = !$pdo->inTransaction();

    if ($startedTransaction) {
        $pdo->beginTransaction();
    }

    try {
        $deleteSeasons = $pdo->prepare('DELETE FROM product_seasons WHERE product_id = :product_id');
        $deleteSeasons->execute([':product_id' => $productId]);

        if ($cleanSeasons !== []) {
            $insertSeason = $pdo->prepare(
                'INSERT INTO product_seasons (product_id, season) VALUES (:product_id, :season)'
            );
            foreach ($cleanSeasons as $season) {
                $insertSeason->execute([
                    ':product_id' => $productId,
                    ':season'     => $season,
                ]);
            }
        }

        $deletePurposes = $pdo->prepare('DELETE FROM product_purposes WHERE product_id = :product_id');
        $deletePurposes->execute([':product_id' => $productId]);

        if ($cleanPurposes !== []) {
            $insertPurpose = $pdo->prepare(
                'INSERT INTO product_purposes (product_id, purpose) VALUES (:product_id, :purpose)'
            );
            foreach ($cleanPurposes as $purpose) {
                $insertPurpose->execute([
                    ':product_id' => $productId,
                    ':purpose'    => $purpose,
                ]);
            }
        }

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

/* ── Галерея изображений товара (product_images) ──────────────── */

function getProductImages(int $productId): array
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT product_images.id, product_images.product_id, product_images.file_id,
                product_images.sort_order, files.original_name, files.variants
         FROM product_images
         INNER JOIN files ON files.id = product_images.file_id
         WHERE product_images.product_id = :product_id
         ORDER BY product_images.sort_order ASC, product_images.id ASC'
    );
    $stmt->execute([':product_id' => $productId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getProductImageFileIds(int $productId): array
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT file_id
         FROM product_images
         WHERE product_id = :product_id AND file_id IS NOT NULL'
    );
    $stmt->execute([':product_id' => $productId]);

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function getProductImageById(int $imageId, int $productId): array|false
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT * FROM product_images WHERE id = :id AND product_id = :product_id LIMIT 1'
    );
    $stmt->execute([
        ':id'         => $imageId,
        ':product_id' => $productId,
    ]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function addProductImage(int $productId, int $fileId, ?int $sortOrder = null): int
{
    $pdo = getDB();

    if ($sortOrder === null) {
        $nextStmt = $pdo->prepare(
            'SELECT COALESCE(MAX(sort_order), -1) + 1 FROM product_images WHERE product_id = :product_id'
        );
        $nextStmt->execute([':product_id' => $productId]);
        $sortOrder = (int)$nextStmt->fetchColumn();
    }

    $stmt = $pdo->prepare(
        'INSERT INTO product_images (product_id, file_id, sort_order)
         VALUES (:product_id, :file_id, :sort_order)'
    );
    $stmt->execute([
        ':product_id' => $productId,
        ':file_id'    => $fileId,
        ':sort_order' => $sortOrder,
    ]);

    return (int)$pdo->lastInsertId();
}

function deleteProductImage(int $imageId): void
{
    $pdo  = getDB();
    $stmt = $pdo->prepare('DELETE FROM product_images WHERE id = :id');
    $stmt->execute([':id' => $imageId]);
}

function generateProductSlug(string $name): string
{
    $translit = [
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'yo',
        'ж' => 'zh', 'з' => 'z', 'и' => 'i', 'й' => 'j', 'к' => 'k', 'л' => 'l', 'м' => 'm',
        'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u',
        'ф' => 'f', 'х' => 'kh', 'ц' => 'ts', 'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sch',
        'ъ' => '', 'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya',
    ];

    $slug = mb_strtolower(trim($name));
    $slug = strtr($slug, $translit);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    $slug = trim($slug, '-');

    return $slug !== '' ? $slug : 'product';
}

function makeUniqueProductSlug(string $baseSlug, int $excludeId = 0): string
{
    $slug    = $baseSlug;
    $counter = 2;

    while (isProductSlugTaken($slug, $excludeId)) {
        $slug = $baseSlug . '-' . $counter;
        $counter++;
    }

    return $slug;
}
