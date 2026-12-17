<?php

/*
Модель категорий каталога. Только SQL через PDO с именованными параметрами.
*/

function getAllCategories(): array
{
    $pdo  = getDB();
    $stmt = $pdo->query(
        'SELECT id, name, slug, description, sort_order, created_at, updated_at
         FROM categories
         ORDER BY sort_order ASC, name ASC'
    );

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getAllCategoriesWithProductCount(): array
{
    $pdo  = getDB();
    $stmt = $pdo->query(
        'SELECT categories.id, categories.name, categories.slug, categories.description,
                categories.sort_order, categories.image_file_id,
                categories.created_at, categories.updated_at,
                files.variants AS cover_variants,
                COUNT(products.id) AS products_count
         FROM categories
         LEFT JOIN files ON files.id = categories.image_file_id
         LEFT JOIN products ON products.category_id = categories.id
         GROUP BY categories.id
         ORDER BY categories.sort_order ASC, categories.name ASC'
    );

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getHomeCategories(int $limit = 6): array
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT categories.id, categories.name, categories.slug, categories.description,
                categories.sort_order, categories.image_file_id,
                files.variants AS cover_variants
         FROM categories
         LEFT JOIN files ON files.id = categories.image_file_id
         ORDER BY categories.sort_order ASC, categories.name ASC
         LIMIT :limit'
    );
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getCategoriesWithPublishedCount(): array
{
    $pdo  = getDB();
    $stmt = $pdo->query(
        'SELECT categories.id, categories.name, categories.slug, categories.description,
                categories.sort_order,
                COUNT(products.id) AS published_count
         FROM categories
         LEFT JOIN products
                ON products.category_id = categories.id
               AND products.is_published = 1
         GROUP BY categories.id
         ORDER BY categories.sort_order ASC, categories.name ASC'
    );

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getCategoryById(int $id): array|false
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT categories.*, files.variants AS cover_variants
         FROM categories
         LEFT JOIN files ON files.id = categories.image_file_id
         WHERE categories.id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getCategoryBySlug(string $slug): array|false
{
    $pdo  = getDB();
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE slug = :slug LIMIT 1');
    $stmt->execute([':slug' => $slug]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function isCategorySlugTaken(string $slug, int $excludeId = 0): bool
{
    $existing = getCategoryBySlug($slug);

    return $existing !== false && (int)$existing['id'] !== $excludeId;
}

function countCategoryProducts(int $categoryId): int
{
    $pdo  = getDB();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = :category_id');
    $stmt->execute([':category_id' => $categoryId]);

    return (int)$stmt->fetchColumn();
}

function createCategory(array $data): int
{
    $imageFileId = isset($data['image_file_id']) && $data['image_file_id'] !== null
        ? (int)$data['image_file_id']
        : null;

    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'INSERT INTO categories (name, slug, description, sort_order, image_file_id, created_at, updated_at)
         VALUES (:name, :slug, :description, :sort_order, :image_file_id, datetime(\'now\'), datetime(\'now\'))'
    );
    $stmt->bindValue(':name', (string)$data['name']);
    $stmt->bindValue(':slug', (string)$data['slug']);
    $stmt->bindValue(':description', (string)$data['description']);
    $stmt->bindValue(':sort_order', (int)$data['sort_order'], PDO::PARAM_INT);
    $stmt->bindValue(':image_file_id', $imageFileId, $imageFileId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->execute();

    return (int)$pdo->lastInsertId();
}

function updateCategory(int $id, array $data): void
{
    $imageFileId = isset($data['image_file_id']) && $data['image_file_id'] !== null
        ? (int)$data['image_file_id']
        : null;

    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'UPDATE categories
         SET name = :name, slug = :slug, description = :description,
             sort_order = :sort_order, image_file_id = :image_file_id,
             updated_at = datetime(\'now\')
         WHERE id = :id'
    );
    $stmt->bindValue(':name', (string)$data['name']);
    $stmt->bindValue(':slug', (string)$data['slug']);
    $stmt->bindValue(':description', (string)$data['description']);
    $stmt->bindValue(':sort_order', (int)$data['sort_order'], PDO::PARAM_INT);
    $stmt->bindValue(':image_file_id', $imageFileId, $imageFileId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
}

function deleteCategory(int $id): void
{
    $pdo  = getDB();
    $stmt = $pdo->prepare('DELETE FROM categories WHERE id = :id');
    $stmt->execute([':id' => $id]);
}

function generateCategorySlug(string $name): string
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

    return $slug !== '' ? $slug : 'category';
}

function makeUniqueCategorySlug(string $baseSlug, int $excludeId = 0): string
{
    $slug    = $baseSlug;
    $counter = 2;

    while (isCategorySlugTaken($slug, $excludeId)) {
        $slug = $baseSlug . '-' . $counter;
        $counter++;
    }

    return $slug;
}
