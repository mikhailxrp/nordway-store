<?php

/*
Сервис списка сравнения товаров. Вся работа с $_SESSION['compare'] сосредоточена здесь.
В сессии хранится список уникальных product_id (не больше COMPARE_LIMIT).
Актуальные характеристики и статус публикации загружаются из БД при показе /compare.
*/

if (!defined('COMPARE_LIMIT')) {
    define('COMPARE_LIMIT', 4);
}

function getCompareIds(): array
{
    $raw = $_SESSION['compare'] ?? [];
    if (!is_array($raw)) {
        return [];
    }

    $ids = [];
    foreach ($raw as $value) {
        $id = (int)$value;
        if ($id > 0 && !in_array($id, $ids, true)) {
            $ids[] = $id;
            if (count($ids) >= COMPARE_LIMIT) {
                break;
            }
        }
    }

    return $ids;
}

function isInCompare(int $productId): bool
{
    if ($productId <= 0) {
        return false;
    }

    return in_array($productId, getCompareIds(), true);
}

function getCompareCount(): int
{
    return count(getCompareIds());
}

/*
Добавляет товар в список сравнения.
Возвращает статус: 'added', 'exists', 'limit' или 'invalid'.
*/
function addToCompare(int $productId): string
{
    if ($productId <= 0) {
        return 'invalid';
    }

    $ids = getCompareIds();

    if (in_array($productId, $ids, true)) {
        return 'exists';
    }

    if (count($ids) >= COMPARE_LIMIT) {
        return 'limit';
    }

    $ids[]               = $productId;
    $_SESSION['compare'] = $ids;

    return 'added';
}

function removeFromCompare(int $productId): bool
{
    if ($productId <= 0) {
        return false;
    }

    $ids      = getCompareIds();
    $filtered = array_values(array_filter(
        $ids,
        static fn (int $id): bool => $id !== $productId
    ));

    if (count($filtered) === count($ids)) {
        return false;
    }

    syncCompareIds($filtered);

    return true;
}

function clearCompare(): void
{
    unset($_SESSION['compare']);
}

function syncCompareIds(array $validIds): void
{
    $clean = [];
    foreach ($validIds as $value) {
        $id = (int)$value;
        if ($id > 0 && !in_array($id, $clean, true)) {
            $clean[] = $id;
            if (count($clean) >= COMPARE_LIMIT) {
                break;
            }
        }
    }

    if ($clean === []) {
        unset($_SESSION['compare']);
        return;
    }

    $_SESSION['compare'] = $clean;
}
