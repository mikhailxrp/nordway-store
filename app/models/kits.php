<?php

/*
Модель готовых экспертных комплектов экипировки (таблицы kits и kit_products).
Только SQL через PDO с параметрами: без рендера, редиректов и сервисов.
*/

/*
Все комплекты для админки и выбора в форме статьи: обложка и число позиций.
*/
function getAllKits(): array
{
    $pdo  = getDB();
    $stmt = $pdo->query(
        'SELECT kits.*,
                files.variants AS cover_variants,
                (SELECT COUNT(*) FROM kit_products WHERE kit_products.kit_id = kits.id) AS products_count,
                (
                    SELECT COUNT(*)
                    FROM kit_products
                    INNER JOIN products ON products.id = kit_products.product_id
                    WHERE kit_products.kit_id = kits.id AND products.is_published = 1
                ) AS published_products_count
         FROM kits
         LEFT JOIN files ON files.id = kits.image_file_id
         ORDER BY kits.sort_order ASC, kits.id ASC'
    );

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/*
Доступные комплекты для витрины: опубликованные и с хотя бы одним опубликованным товаром.
$limit = 0 — без ограничения.
*/
function getAvailableKits(int $limit = 0): array
{
    $pdo = getDB();
    $sql = 'SELECT kits.*, files.variants AS cover_variants
            FROM kits
            LEFT JOIN files ON files.id = kits.image_file_id
            WHERE kits.status = :status
              AND EXISTS (
                  SELECT 1
                  FROM kit_products
                  INNER JOIN products ON products.id = kit_products.product_id
                  WHERE kit_products.kit_id = kits.id AND products.is_published = 1
              )
            ORDER BY kits.sort_order ASC, kits.id ASC';

    if ($limit > 0) {
        $sql .= ' LIMIT :limit';
    }

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':status', 'published');
    if ($limit > 0) {
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    }
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/*
Есть ли хотя бы один доступный комплект — для вывода ссылок в шапке и подвале.
*/
function hasAvailableKits(): bool
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT EXISTS (
             SELECT 1
             FROM kits
             WHERE kits.status = :status
               AND EXISTS (
                   SELECT 1
                   FROM kit_products
                   INNER JOIN products ON products.id = kit_products.product_id
                   WHERE kit_products.kit_id = kits.id AND products.is_published = 1
               )
         )'
    );
    $stmt->execute([':status' => 'published']);

    return (int)$stmt->fetchColumn() === 1;
}

function getAvailableKitBySlug(string $slug): array|false
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT kits.*, files.variants AS cover_variants
         FROM kits
         LEFT JOIN files ON files.id = kits.image_file_id
         WHERE kits.slug = :slug
           AND kits.status = :status
           AND EXISTS (
               SELECT 1
               FROM kit_products
               INNER JOIN products ON products.id = kit_products.product_id
               WHERE kit_products.kit_id = kits.id AND products.is_published = 1
           )
         LIMIT 1'
    );
    $stmt->execute([':slug' => $slug, ':status' => 'published']);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getAvailableKitById(int $id): array|false
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT kits.*, files.variants AS cover_variants
         FROM kits
         LEFT JOIN files ON files.id = kits.image_file_id
         WHERE kits.id = :id
           AND kits.status = :status
           AND EXISTS (
               SELECT 1
               FROM kit_products
               INNER JOIN products ON products.id = kit_products.product_id
               WHERE kit_products.kit_id = kits.id AND products.is_published = 1
           )
         LIMIT 1'
    );
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->bindValue(':status', 'published');
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getKitById(int $id): array|false
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT kits.*, files.variants AS cover_variants
         FROM kits
         LEFT JOIN files ON files.id = kits.image_file_id
         WHERE kits.id = :id
         LIMIT 1'
    );
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getKitBySlug(string $slug): array|false
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT kits.*, files.variants AS cover_variants
         FROM kits
         LEFT JOIN files ON files.id = kits.image_file_id
         WHERE kits.slug = :slug
         LIMIT 1'
    );
    $stmt->execute([':slug' => $slug]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/*
ID товаров комплекта в сохранённом порядке — для формы админки.
*/
function getKitProductIds(int $kitId): array
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT product_id FROM kit_products WHERE kit_id = :kit_id ORDER BY sort_order ASC, product_id ASC'
    );
    $stmt->bindValue(':kit_id', $kitId, PDO::PARAM_INT);
    $stmt->execute();

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/*
Опубликованные товары комплекта с категорией и первым фото — для витрины и планировщика.
*/
function getKitPublishedProducts(int $kitId): array
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT products.id, products.name, products.slug, products.price, products.weight_g,
                products.volume_l, products.material, products.waterproof_mm,
                products.short_description, products.is_featured, products.category_id,
                categories.name AS category_name,
                categories.slug AS category_slug,
                categories.sort_order AS category_sort_order,
                (
                    SELECT files.variants
                    FROM product_images
                    INNER JOIN files ON files.id = product_images.file_id
                    WHERE product_images.product_id = products.id
                    ORDER BY product_images.sort_order ASC, product_images.id ASC
                    LIMIT 1
                ) AS cover_variants
         FROM kit_products
         INNER JOIN products ON products.id = kit_products.product_id
         INNER JOIN categories ON categories.id = products.category_id
         WHERE kit_products.kit_id = :kit_id AND products.is_published = 1
         ORDER BY kit_products.sort_order ASC, products.id ASC'
    );
    $stmt->bindValue(':kit_id', $kitId, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/*
Число снятых с публикации товаров в комплекте — для предупреждения в планировщике.
*/
function countKitUnpublishedProducts(int $kitId): int
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM kit_products
         INNER JOIN products ON products.id = kit_products.product_id
         WHERE kit_products.kit_id = :kit_id AND products.is_published <> 1'
    );
    $stmt->bindValue(':kit_id', $kitId, PDO::PARAM_INT);
    $stmt->execute();

    return (int)$stmt->fetchColumn();
}

/*
Товары для выбора чекбоксами в форме комплекта, сгруппированные по категориям.
*/
function getProductsForKitPicker(): array
{
    $pdo  = getDB();
    $stmt = $pdo->query(
        'SELECT products.id, products.name, products.price, products.is_published, categories.name AS category_name
         FROM products
         INNER JOIN categories ON categories.id = products.category_id
         ORDER BY categories.sort_order ASC, categories.name ASC, products.name ASC'
    );

    $groups = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $groups[(string)$row['category_name']][] = $row;
    }

    return $groups;
}

/*
Какие из переданных ID — существующие товары. Для валидатора комплекта.
*/
function filterExistingKitProductIds(array $ids): array
{
    $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));

    if ($cleanIds === []) {
        return [];
    }

    $pdo          = getDB();
    $placeholders = implode(', ', array_fill(0, count($cleanIds), '?'));
    $stmt         = $pdo->prepare('SELECT id FROM products WHERE id IN (' . $placeholders . ')');
    foreach ($cleanIds as $index => $id) {
        $stmt->bindValue($index + 1, $id, PDO::PARAM_INT);
    }
    $stmt->execute();

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/*
Замена состава комплекта. Вызывается внутри транзакции createKit/updateKit.
*/
function saveKitProducts(int $kitId, array $productIds): void
{
    $pdo = getDB();

    $delete = $pdo->prepare('DELETE FROM kit_products WHERE kit_id = :kit_id');
    $delete->bindValue(':kit_id', $kitId, PDO::PARAM_INT);
    $delete->execute();

    $insert = $pdo->prepare(
        'INSERT INTO kit_products (kit_id, product_id, sort_order) VALUES (:kit_id, :product_id, :sort_order)'
    );

    foreach (array_values($productIds) as $sortOrder => $productId) {
        $insert->bindValue(':kit_id', $kitId, PDO::PARAM_INT);
        $insert->bindValue(':product_id', (int)$productId, PDO::PARAM_INT);
        $insert->bindValue(':sort_order', $sortOrder, PDO::PARAM_INT);
        $insert->execute();
    }
}

/*
Комплект и его состав сохраняются одной транзакцией.
*/
function createKit(array $data, array $productIds): int
{
    $pdo = getDB();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO kits (
                 slug, title, description, badge, trip_type, season, experience,
                 duration, people, budget, status, sort_order, created_at, updated_at
             ) VALUES (
                 :slug, :title, :description, :badge, :trip_type, :season, :experience,
                 :duration, :people, :budget, :status, :sort_order, datetime(\'now\'), datetime(\'now\')
             )'
        );
        $stmt->bindValue(':slug', (string)$data['slug']);
        $stmt->bindValue(':title', (string)$data['title']);
        $stmt->bindValue(':description', (string)($data['description'] ?? ''));
        $stmt->bindValue(':badge', (string)($data['badge'] ?? ''));
        $stmt->bindValue(':trip_type', (string)$data['trip_type']);
        $stmt->bindValue(':season', (string)$data['season']);
        $stmt->bindValue(':experience', (string)($data['experience'] ?? 'amateur'));
        $stmt->bindValue(':duration', (int)$data['duration'], PDO::PARAM_INT);
        $stmt->bindValue(':people', (string)$data['people']);
        $stmt->bindValue(':budget', (int)$data['budget'], PDO::PARAM_INT);
        $stmt->bindValue(':status', (string)($data['status'] ?? 'draft'));
        $stmt->bindValue(':sort_order', (int)($data['sort_order'] ?? 0), PDO::PARAM_INT);
        $stmt->execute();

        $kitId = (int)$pdo->lastInsertId();
        saveKitProducts($kitId, $productIds);

        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }

    return $kitId;
}

function updateKit(int $id, array $data, array $productIds): void
{
    $pdo = getDB();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            'UPDATE kits
             SET slug = :slug, title = :title, description = :description, badge = :badge,
                 trip_type = :trip_type, season = :season, experience = :experience,
                 duration = :duration, people = :people, budget = :budget,
                 status = :status, sort_order = :sort_order, updated_at = datetime(\'now\')
             WHERE id = :id'
        );
        $stmt->bindValue(':slug', (string)$data['slug']);
        $stmt->bindValue(':title', (string)$data['title']);
        $stmt->bindValue(':description', (string)($data['description'] ?? ''));
        $stmt->bindValue(':badge', (string)($data['badge'] ?? ''));
        $stmt->bindValue(':trip_type', (string)$data['trip_type']);
        $stmt->bindValue(':season', (string)$data['season']);
        $stmt->bindValue(':experience', (string)($data['experience'] ?? 'amateur'));
        $stmt->bindValue(':duration', (int)$data['duration'], PDO::PARAM_INT);
        $stmt->bindValue(':people', (string)$data['people']);
        $stmt->bindValue(':budget', (int)$data['budget'], PDO::PARAM_INT);
        $stmt->bindValue(':status', (string)($data['status'] ?? 'draft'));
        $stmt->bindValue(':sort_order', (int)($data['sort_order'] ?? 0), PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        saveKitProducts($id, $productIds);

        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}

function setKitCover(int $id, ?int $fileId): void
{
    $pdo  = getDB();
    $stmt = $pdo->prepare('UPDATE kits SET image_file_id = :file_id, updated_at = datetime(\'now\') WHERE id = :id');
    $stmt->bindValue(':file_id', $fileId, $fileId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
}

function deleteKit(int $id): void
{
    $pdo  = getDB();
    $stmt = $pdo->prepare('DELETE FROM kits WHERE id = :id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
}

function generateKitSlug(string $title): string
{
    $translit = [
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'yo',
        'ж' => 'zh', 'з' => 'z', 'и' => 'i', 'й' => 'j', 'к' => 'k', 'л' => 'l', 'м' => 'm',
        'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u',
        'ф' => 'f', 'х' => 'kh', 'ц' => 'ts', 'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sch',
        'ъ' => '', 'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya',
    ];

    $slug = mb_strtolower(trim($title));
    $slug = strtr($slug, $translit);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    $slug = trim($slug, '-');

    return $slug !== '' ? $slug : 'kit';
}

function makeUniqueKitSlug(string $baseSlug, int $excludeId = 0): string
{
    $slug    = $baseSlug;
    $counter = 2;

    while (true) {
        $existing = getKitBySlug($slug);

        if ($existing === false || (int)$existing['id'] === $excludeId) {
            return $slug;
        }

        $slug = $baseSlug . '-' . $counter;
        $counter++;
    }
}
