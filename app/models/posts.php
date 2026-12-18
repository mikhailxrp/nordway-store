<?php

/*
Модель — файл с функциями, не класс.
Здесь и только здесь пишется SQL. Модель ничего не рендерит,
не редиректит и не вызывает сервисы.

Все параметры передаются через prepared statements.
Конкатенация переменных в SQL запрещена.

Записи — статьи журнала NORDWAY: рубрика (POST_RUBRICS), тип похода для
перехода в планировщик (PRODUCT_PURPOSES или пусто) и товары статьи
(post_products). Справочники — config/journal.php.
*/

/*
Общая часть выборки статьи для витрины: обложка и поля карточки.
*/
const POST_CARD_COLUMNS = 'posts.id, posts.title, posts.slug, posts.excerpt, posts.content,
        posts.rubric, posts.trip_type, posts.kit_id, posts.created_at, files.variants AS cover_variants';

function getPublishedPosts(int $limit = 20, int $offset = 0): array
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT posts.id, posts.title, posts.slug, posts.excerpt, posts.content, posts.created_at,
                files.variants AS cover_variants
         FROM posts
         LEFT JOIN files ON files.id = posts.cover_file_id
         WHERE posts.status = :status
         ORDER BY posts.position ASC, posts.created_at DESC
         LIMIT :limit OFFSET :offset'
    );

    // LIMIT/OFFSET — только через bindValue с PARAM_INT.
    $stmt->bindValue(':status', 'published');
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/*
Все статьи для админки: обложка, рубрика и число привязанных товаров.
*/
function getAllPosts(): array
{
    $pdo  = getDB();
    $stmt = $pdo->query(
        'SELECT posts.id, posts.title, posts.slug, posts.status, posts.rubric, posts.position,
                posts.created_at, posts.updated_at,
                files.variants AS cover_variants,
                (SELECT COUNT(*) FROM post_products WHERE post_products.post_id = posts.id) AS products_count
         FROM posts
         LEFT JOIN files ON files.id = posts.cover_file_id
         ORDER BY posts.position ASC, posts.created_at DESC'
    );

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/*
Опубликованные статьи журнала, свежие первыми. $rubric = null — все рубрики.
Порядок: позиция (ручная сортировка в админке), затем дата.
*/
function getPublishedJournalPosts(?string $rubric, int $limit): array
{
    $pdo = getDB();
    $sql = 'SELECT ' . POST_CARD_COLUMNS . '
            FROM posts
            LEFT JOIN files ON files.id = posts.cover_file_id
            WHERE posts.status = :status';

    if ($rubric !== null) {
        $sql .= ' AND posts.rubric = :rubric';
    }

    $sql .= ' ORDER BY posts.position ASC, posts.created_at DESC, posts.id DESC LIMIT :limit';

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':status', 'published');
    if ($rubric !== null) {
        $stmt->bindValue(':rubric', $rubric);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/*
Число опубликованных статей по рубрикам: ['routes' => 2, …].
*/
function countPublishedPostsByRubric(): array
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT rubric, COUNT(*) AS posts_count
         FROM posts
         WHERE status = :status
         GROUP BY rubric'
    );
    $stmt->execute([':status' => 'published']);

    $counts = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $counts[(string)$row['rubric']] = (int)$row['posts_count'];
    }

    return $counts;
}

/*
«Читайте также»: другие опубликованные статьи, сначала той же рубрики.
*/
function getRelatedJournalPosts(int $postId, string $rubric, int $limit): array
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT ' . POST_CARD_COLUMNS . '
         FROM posts
         LEFT JOIN files ON files.id = posts.cover_file_id
         WHERE posts.status = :status AND posts.id <> :id
         ORDER BY CASE WHEN posts.rubric = :rubric THEN 0 ELSE 1 END,
                  posts.position ASC, posts.created_at DESC, posts.id DESC
         LIMIT :limit'
    );
    $stmt->bindValue(':status', 'published');
    $stmt->bindValue(':id', $postId, PDO::PARAM_INT);
    $stmt->bindValue(':rubric', $rubric);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getPublishedPostBySlug(string $slug): array|false
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT ' . POST_CARD_COLUMNS . '
         FROM posts
         LEFT JOIN files ON files.id = posts.cover_file_id
         WHERE posts.slug = :slug AND posts.status = :status
         LIMIT 1'
    );
    $stmt->execute([':slug' => $slug, ':status' => 'published']);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/*
ID товаров статьи в сохранённом порядке — для формы админки.
*/
function getPostProductIds(int $postId): array
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT product_id FROM post_products WHERE post_id = :post_id ORDER BY sort_order ASC, product_id ASC'
    );
    $stmt->bindValue(':post_id', $postId, PDO::PARAM_INT);
    $stmt->execute();

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/*
Набор товаров статьи целиком заменяется переданным списком.
Вызывается внутри транзакции createPost/updatePost.
*/
function savePostProducts(int $postId, array $productIds): void
{
    $pdo = getDB();

    $delete = $pdo->prepare('DELETE FROM post_products WHERE post_id = :post_id');
    $delete->bindValue(':post_id', $postId, PDO::PARAM_INT);
    $delete->execute();

    $insert = $pdo->prepare(
        'INSERT INTO post_products (post_id, product_id, sort_order) VALUES (:post_id, :product_id, :sort_order)'
    );

    foreach (array_values($productIds) as $sortOrder => $productId) {
        $insert->bindValue(':post_id', $postId, PDO::PARAM_INT);
        $insert->bindValue(':product_id', (int)$productId, PDO::PARAM_INT);
        $insert->bindValue(':sort_order', $sortOrder, PDO::PARAM_INT);
        $insert->execute();
    }
}

/*
Товары статьи для витрины: только опубликованные, в порядке привязки.
has_variants — у товара есть активные варианты (цена «от», ссылка «Выбрать»).
*/
function getPublishedPostProducts(int $postId): array
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT products.id, products.name, products.slug, products.price, products.weight_g,
                categories.name AS category_name,
                (
                    SELECT files.variants
                    FROM product_images
                    INNER JOIN files ON files.id = product_images.file_id
                    WHERE product_images.product_id = products.id
                    ORDER BY product_images.sort_order ASC, product_images.id ASC
                    LIMIT 1
                ) AS cover_variants,
                EXISTS (
                    SELECT 1 FROM product_variants
                    WHERE product_variants.product_id = products.id AND product_variants.is_active = 1
                ) AS has_variants
         FROM post_products
         INNER JOIN products ON products.id = post_products.product_id
         INNER JOIN categories ON categories.id = products.category_id
         WHERE post_products.post_id = :post_id AND products.is_published = 1
         ORDER BY post_products.sort_order ASC, products.id ASC'
    );
    $stmt->bindValue(':post_id', $postId, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/*
Товары для выбора в форме статьи: все товары, сгруппированные по категориям.
Черновики тоже показываются — на витрине они всё равно не выводятся.
*/
function getProductsForPostPicker(): array
{
    $pdo  = getDB();
    $stmt = $pdo->query(
        'SELECT products.id, products.name, products.is_published, categories.name AS category_name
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
Какие из переданных ID — существующие товары. Для валидатора.
*/
function filterExistingProductIds(array $ids): array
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

function getPostById(int $id): array|false
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT posts.*, files.variants AS cover_variants
         FROM posts
         LEFT JOIN files ON files.id = posts.cover_file_id
         WHERE posts.id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getPostBySlug(string $slug): array|false
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT posts.*, files.variants AS cover_variants
         FROM posts
         LEFT JOIN files ON files.id = posts.cover_file_id
         WHERE posts.slug = :slug
         LIMIT 1'
    );
    $stmt->execute([':slug' => $slug]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/*
Статья и её товары сохраняются одной транзакцией.
$productIds = null — набор товаров не трогается.
*/
function createPost(array $data, ?array $productIds = null): int
{
    $pdo = getDB();
    $pdo->beginTransaction();

    try {
        $kitId = isset($data['kit_id']) && (int)$data['kit_id'] > 0 ? (int)$data['kit_id'] : null;

        $stmt = $pdo->prepare(
            'INSERT INTO posts (title, slug, excerpt, content, status, rubric, trip_type, kit_id, position, created_at, updated_at)
             VALUES (:title, :slug, :excerpt, :content, :status, :rubric, :trip_type, :kit_id, :position, datetime(\'now\'), datetime(\'now\'))'
        );
        $stmt->bindValue(':title', $data['title']);
        $stmt->bindValue(':slug', $data['slug']);
        $stmt->bindValue(':excerpt', $data['excerpt']);
        $stmt->bindValue(':content', $data['content']);
        $stmt->bindValue(':status', $data['status']);
        $stmt->bindValue(':rubric', (string)($data['rubric'] ?? 'tips'));
        $stmt->bindValue(':trip_type', (string)($data['trip_type'] ?? ''));
        $stmt->bindValue(':kit_id', $kitId, $kitId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':position', (int)($data['position'] ?? 1), PDO::PARAM_INT);
        $stmt->execute();

        $postId = (int)$pdo->lastInsertId();

        if ($productIds !== null) {
            savePostProducts($postId, $productIds);
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }

    return $postId;
}

function updatePost(int $id, array $data, ?array $productIds = null): void
{
    $pdo = getDB();
    $pdo->beginTransaction();

    try {
        $kitId = isset($data['kit_id']) && (int)$data['kit_id'] > 0 ? (int)$data['kit_id'] : null;

        $stmt = $pdo->prepare(
            'UPDATE posts
             SET title = :title, slug = :slug, excerpt = :excerpt, content = :content,
                 status = :status, rubric = :rubric, trip_type = :trip_type, kit_id = :kit_id, position = :position,
                 updated_at = datetime(\'now\')
             WHERE id = :id'
        );
        $stmt->bindValue(':title', $data['title']);
        $stmt->bindValue(':slug', $data['slug']);
        $stmt->bindValue(':excerpt', $data['excerpt']);
        $stmt->bindValue(':content', $data['content']);
        $stmt->bindValue(':status', $data['status']);
        $stmt->bindValue(':rubric', (string)($data['rubric'] ?? 'tips'));
        $stmt->bindValue(':trip_type', (string)($data['trip_type'] ?? ''));
        $stmt->bindValue(':kit_id', $kitId, $kitId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':position', (int)($data['position'] ?? 1), PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        if ($productIds !== null) {
            savePostProducts($id, $productIds);
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}

/*
Обложка — ID записи в files или null, если обложки нет.
Файлы на диске модель не трогает: их удаляет сервис images.php.
*/
function setPostCover(int $id, ?int $fileId): void
{
    $pdo  = getDB();
    $stmt = $pdo->prepare('UPDATE posts SET cover_file_id = :file_id, updated_at = datetime(\'now\') WHERE id = :id');
    $stmt->bindValue(':file_id', $fileId, $fileId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
}

function setPostKit(int $id, ?int $kitId): void
{
    $pdo  = getDB();
    $stmt = $pdo->prepare('UPDATE posts SET kit_id = :kit_id, updated_at = datetime(\'now\') WHERE id = :id');
    $stmt->bindValue(':kit_id', $kitId, $kitId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
}

function deletePost(int $id): void
{
    $pdo  = getDB();
    $stmt = $pdo->prepare('DELETE FROM posts WHERE id = :id');
    $stmt->execute([':id' => $id]);
}

/*
Транслитерация заголовка в slug.
Slug формируется один раз при создании и при правке заголовка
не пересчитывается — иначе ломаются внешние ссылки.
*/
function generatePostSlug(string $title): string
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

    return $slug !== '' ? $slug : 'post';
}

/*
Уникальность slug: к базовому добавляется -2, -3 и т. д.
$excludeId — при правке исключаем саму запись из проверки.
*/
function makeUniquePostSlug(string $baseSlug, int $excludeId = 0): string
{
    $slug    = $baseSlug;
    $counter = 2;

    while (true) {
        $existing = getPostBySlug($slug);

        if ($existing === false || (int)$existing['id'] === $excludeId) {
            return $slug;
        }

        $slug = $baseSlug . '-' . $counter;
        $counter++;
    }
}
