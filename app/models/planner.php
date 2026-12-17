<?php

/*
Модель правил подбора планировщика экипировки (planner_rules)
и выборки кандидатов для комплекта. Только SQL через PDO с именованными параметрами.
*/

function getAllPlannerRules(): array
{
    $pdo  = getDB();
    $stmt = $pdo->query(
        'SELECT planner_rules.id,
                planner_rules.category_id,
                planner_rules.trip_type,
                planner_rules.season,
                planner_rules.created_at,
                categories.name AS category_name,
                categories.slug AS category_slug,
                categories.sort_order AS category_sort_order
         FROM planner_rules
         INNER JOIN categories ON categories.id = planner_rules.category_id
         ORDER BY planner_rules.trip_type ASC,
                  planner_rules.season ASC,
                  categories.sort_order ASC,
                  categories.name ASC'
    );

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getPlannerRuleById(int $id): array|false
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT planner_rules.id,
                planner_rules.category_id,
                planner_rules.trip_type,
                planner_rules.season,
                planner_rules.created_at,
                categories.name AS category_name
         FROM planner_rules
         INNER JOIN categories ON categories.id = planner_rules.category_id
         WHERE planner_rules.id = :id
         LIMIT 1'
    );
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function isPlannerRuleTaken(int $categoryId, string $tripType, string $season): bool
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT 1
         FROM planner_rules
         WHERE category_id = :category_id
           AND trip_type = :trip_type
           AND season = :season
         LIMIT 1'
    );
    $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
    $stmt->bindValue(':trip_type', $tripType, PDO::PARAM_STR);
    $stmt->bindValue(':season', $season, PDO::PARAM_STR);
    $stmt->execute();

    return $stmt->fetchColumn() !== false;
}

function createPlannerRule(int $categoryId, string $tripType, string $season): int
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'INSERT INTO planner_rules (category_id, trip_type, season, created_at)
         VALUES (:category_id, :trip_type, :season, datetime(\'now\'))'
    );
    $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
    $stmt->bindValue(':trip_type', $tripType, PDO::PARAM_STR);
    $stmt->bindValue(':season', $season, PDO::PARAM_STR);
    $stmt->execute();

    return (int)$pdo->lastInsertId();
}

function deletePlannerRule(int $id): void
{
    $pdo  = getDB();
    $stmt = $pdo->prepare('DELETE FROM planner_rules WHERE id = :id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
}

function getRequiredCategories(string $tripType, string $season): array
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT categories.id,
                categories.name,
                categories.slug,
                categories.sort_order
         FROM planner_rules
         INNER JOIN categories ON categories.id = planner_rules.category_id
         WHERE planner_rules.trip_type = :trip_type
           AND planner_rules.season = :season
         ORDER BY categories.sort_order ASC, categories.name ASC'
    );
    $stmt->bindValue(':trip_type', $tripType, PDO::PARAM_STR);
    $stmt->bindValue(':season', $season, PDO::PARAM_STR);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getPlannerCandidates(int $categoryId, string $season, string $tripType, int $limit = 7): array
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT products.id,
                products.category_id,
                products.name,
                products.slug,
                products.sku,
                products.short_description,
                products.price,
                products.old_price,
                products.weight_g,
                products.volume_l,
                products.material,
                products.waterproof_mm,
                products.duration_days,
                products.is_featured,
                (
                    SELECT files.variants
                    FROM product_images
                    INNER JOIN files ON files.id = product_images.file_id
                    WHERE product_images.product_id = products.id
                    ORDER BY product_images.sort_order ASC, product_images.id ASC
                    LIMIT 1
                ) AS cover_variants
         FROM products
         WHERE products.category_id = :category_id
           AND products.is_published = 1
           AND EXISTS (
               SELECT 1
               FROM product_seasons ps
               WHERE ps.product_id = products.id
                 AND ps.season = :season
           )
           AND EXISTS (
               SELECT 1
               FROM product_purposes pp
               WHERE pp.product_id = products.id
                 AND pp.purpose = :trip_type
           )
         ORDER BY products.is_featured DESC, products.price ASC, products.id ASC
         LIMIT :limit'
    );
    $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
    $stmt->bindValue(':season', $season, PDO::PARAM_STR);
    $stmt->bindValue(':trip_type', $tripType, PDO::PARAM_STR);
    $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
