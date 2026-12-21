<?php

/*
Модель сохранённых проектов путешествий (таблицы saved_trips и saved_trip_items).
Только SQL через PDO с параметрами; каждая выборка, правка и удаление ограничены user_id.
*/

function countSavedTripsByUser(int $userId): int
{
    $pdo  = getDB();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM saved_trips WHERE user_id = :user_id');
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->execute();

    return (int)$stmt->fetchColumn();
}

function getSavedTripsByUser(int $userId): array
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT *
         FROM saved_trips
         WHERE user_id = :user_id
         ORDER BY updated_at DESC, id DESC'
    );
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getSavedTripByIdForUser(int $tripId, int $userId): array|false
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT *
         FROM saved_trips
         WHERE id = :id AND user_id = :user_id
         LIMIT 1'
    );
    $stmt->bindValue(':id', $tripId, PDO::PARAM_INT);
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/*
Позиции одного сохранённого проекта в исходном порядке (включая снятые с публикации
товары, чтобы показать их строкой «Больше не продаётся»).
*/
function getSavedTripItems(int $tripId, int $userId): array
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT saved_trip_items.trip_id,
                saved_trip_items.product_id,
                saved_trip_items.already_owned,
                saved_trip_items.sort_order,
                products.id,
                products.name,
                products.slug,
                products.price,
                products.weight_g,
                products.volume_l,
                products.material,
                products.waterproof_mm,
                products.short_description,
                products.is_featured,
                products.is_published,
                products.category_id,
                categories.name AS category_name,
                categories.slug AS category_slug,
                (
                    SELECT files.variants
                    FROM product_images
                    INNER JOIN files ON files.id = product_images.file_id
                    WHERE product_images.product_id = products.id
                    ORDER BY product_images.sort_order ASC, product_images.id ASC
                    LIMIT 1
                ) AS cover_variants
         FROM saved_trip_items
         INNER JOIN saved_trips ON saved_trips.id = saved_trip_items.trip_id
         INNER JOIN products ON products.id = saved_trip_items.product_id
         INNER JOIN categories ON categories.id = products.category_id
         WHERE saved_trip_items.trip_id = :trip_id
           AND saved_trips.user_id = :user_id
         ORDER BY saved_trip_items.sort_order ASC, products.id ASC'
    );
    $stmt->bindValue(':trip_id', $tripId, PDO::PARAM_INT);
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/*
Пакетная загрузка позиций для списка проектов покупателя (/account/trips).
Возвращает карту [trip_id => [rows...]].
*/
function getSavedTripItemsByTripIds(array $tripIds, int $userId): array
{
    $cleanIds = array_values(array_unique(array_filter(array_map('intval', $tripIds), static fn(int $id): bool => $id > 0)));
    if ($cleanIds === []) {
        return [];
    }

    $pdo          = getDB();
    $placeholders = implode(', ', array_fill(0, count($cleanIds), '?'));
    $stmt         = $pdo->prepare(
        'SELECT saved_trip_items.trip_id,
                saved_trip_items.product_id,
                saved_trip_items.already_owned,
                saved_trip_items.sort_order,
                products.id,
                products.name,
                products.price,
                products.weight_g,
                products.is_published
         FROM saved_trip_items
         INNER JOIN saved_trips ON saved_trips.id = saved_trip_items.trip_id
         INNER JOIN products ON products.id = saved_trip_items.product_id
         WHERE saved_trips.user_id = ?
           AND saved_trip_items.trip_id IN (' . $placeholders . ')
         ORDER BY saved_trip_items.trip_id ASC, saved_trip_items.sort_order ASC, products.id ASC'
    );

    $stmt->bindValue(1, $userId, PDO::PARAM_INT);
    foreach ($cleanIds as $index => $tripId) {
        $stmt->bindValue($index + 2, $tripId, PDO::PARAM_INT);
    }
    $stmt->execute();

    $grouped = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $grouped[(int)$row['trip_id']][] = $row;
    }

    return $grouped;
}

/*
Опубликованные товары по списку ID с категорией и первым фото — для черновика
в сессии (?draft=1) и проверки публикуемости в контроллере сохранения.
Возвращает записи в порядке переданных ID.
*/
function getPublishedPlannerProductsByIds(array $productIds): array
{
    $cleanIds = array_values(array_unique(array_filter(array_map('intval', $productIds), static fn(int $id): bool => $id > 0)));
    if ($cleanIds === []) {
        return [];
    }

    $pdo          = getDB();
    $placeholders = implode(', ', array_fill(0, count($cleanIds), '?'));
    $stmt         = $pdo->prepare(
        'SELECT products.id,
                products.name,
                products.slug,
                products.price,
                products.weight_g,
                products.volume_l,
                products.material,
                products.waterproof_mm,
                products.short_description,
                products.is_featured,
                products.is_published,
                products.category_id,
                categories.name AS category_name,
                categories.slug AS category_slug,
                (
                    SELECT files.variants
                    FROM product_images
                    INNER JOIN files ON files.id = product_images.file_id
                    WHERE product_images.product_id = products.id
                    ORDER BY product_images.sort_order ASC, product_images.id ASC
                    LIMIT 1
                ) AS cover_variants
         FROM products
         INNER JOIN categories ON categories.id = products.category_id
         WHERE products.is_published = 1
           AND products.id IN (' . $placeholders . ')'
    );

    foreach ($cleanIds as $index => $id) {
        $stmt->bindValue($index + 1, $id, PDO::PARAM_INT);
    }
    $stmt->execute();

    $byId = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $byId[(int)$row['id']] = $row;
    }

    $ordered = [];
    foreach ($cleanIds as $id) {
        if (isset($byId[$id])) {
            $ordered[] = $byId[$id];
        }
    }

    return $ordered;
}

/*
Замена позиций проекта. Вызывается внутри транзакции createSavedTrip / updateSavedTrip.
*/
function saveSavedTripItems(int $tripId, array $items): void
{
    $pdo = getDB();

    $delete = $pdo->prepare('DELETE FROM saved_trip_items WHERE trip_id = :trip_id');
    $delete->bindValue(':trip_id', $tripId, PDO::PARAM_INT);
    $delete->execute();

    $insert = $pdo->prepare(
        'INSERT INTO saved_trip_items (trip_id, product_id, already_owned, sort_order)
         VALUES (:trip_id, :product_id, :already_owned, :sort_order)'
    );

    foreach (array_values($items) as $sortOrder => $item) {
        $insert->bindValue(':trip_id', $tripId, PDO::PARAM_INT);
        $insert->bindValue(':product_id', (int)$item['product_id'], PDO::PARAM_INT);
        $insert->bindValue(':already_owned', !empty($item['already_owned']) ? 1 : 0, PDO::PARAM_INT);
        $insert->bindValue(':sort_order', $sortOrder, PDO::PARAM_INT);
        $insert->execute();
    }
}

/*
Создание проекта и его позиций одной транзакцией.
*/
function createSavedTrip(int $userId, array $data, array $items): int
{
    $pdo = getDB();
    $pdo->beginTransaction();

    try {
        $kitId = isset($data['kit_id']) && (int)$data['kit_id'] > 0 ? (int)$data['kit_id'] : null;

        $stmt = $pdo->prepare(
            'INSERT INTO saved_trips (
                 user_id, kit_id, title, notes, trip_type, season, experience,
                 duration, people, budget, created_at, updated_at
             ) VALUES (
                 :user_id, :kit_id, :title, :notes, :trip_type, :season, :experience,
                 :duration, :people, :budget, datetime(\'now\'), datetime(\'now\')
             )'
        );
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':kit_id', $kitId, $kitId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':title', (string)$data['title']);
        $stmt->bindValue(':notes', (string)($data['notes'] ?? ''));
        $stmt->bindValue(':trip_type', (string)$data['trip_type']);
        $stmt->bindValue(':season', (string)$data['season']);
        $stmt->bindValue(':experience', (string)$data['experience']);
        $stmt->bindValue(':duration', (int)$data['duration'], PDO::PARAM_INT);
        $stmt->bindValue(':people', (string)$data['people']);
        $stmt->bindValue(':budget', (int)$data['budget'], PDO::PARAM_INT);
        $stmt->execute();

        $tripId = (int)$pdo->lastInsertId();
        saveSavedTripItems($tripId, $items);

        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }

    return $tripId;
}

/*
Обновление проекта покупателя и его позиций одной транзакцией.
Если проект не найден или принадлежит другому пользователю, откатывает и возвращает false.
*/
function updateSavedTrip(int $tripId, int $userId, array $data, array $items): bool
{
    $pdo = getDB();
    $pdo->beginTransaction();

    try {
        $kitId = isset($data['kit_id']) && (int)$data['kit_id'] > 0 ? (int)$data['kit_id'] : null;

        $stmt = $pdo->prepare(
            'UPDATE saved_trips
             SET kit_id = :kit_id,
                 title = :title,
                 notes = :notes,
                 trip_type = :trip_type,
                 season = :season,
                 experience = :experience,
                 duration = :duration,
                 people = :people,
                 budget = :budget,
                 updated_at = datetime(\'now\')
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->bindValue(':kit_id', $kitId, $kitId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':title', (string)$data['title']);
        $stmt->bindValue(':notes', (string)($data['notes'] ?? ''));
        $stmt->bindValue(':trip_type', (string)$data['trip_type']);
        $stmt->bindValue(':season', (string)$data['season']);
        $stmt->bindValue(':experience', (string)$data['experience']);
        $stmt->bindValue(':duration', (int)$data['duration'], PDO::PARAM_INT);
        $stmt->bindValue(':people', (string)$data['people']);
        $stmt->bindValue(':budget', (int)$data['budget'], PDO::PARAM_INT);
        $stmt->bindValue(':id', $tripId, PDO::PARAM_INT);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->rowCount() === 0) {
            $pdo->rollBack();
            return false;
        }

        saveSavedTripItems($tripId, $items);
        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }

    return true;
}

function deleteSavedTrip(int $tripId, int $userId): bool
{
    $pdo  = getDB();
    $stmt = $pdo->prepare('DELETE FROM saved_trips WHERE id = :id AND user_id = :user_id');
    $stmt->bindValue(':id', $tripId, PDO::PARAM_INT);
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->rowCount() > 0;
}
