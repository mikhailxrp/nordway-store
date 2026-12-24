<?php

/*
Сервис списка сравнения товаров. Только здесь решается, где хранится список:
у покупателя — в user_compare_items, у гостя и администратора — в $_SESSION['compare'].
В списке уникальные product_id в порядке добавления, не больше COMPARE_LIMIT.
Актуальные характеристики и статус публикации загружаются из БД при показе /compare.
*/

require_once ROOT . 'app/models/compare.php';
require_once ROOT . 'app/models/products.php';

if (!defined('COMPARE_LIMIT')) {
    define('COMPARE_LIMIT', 4);
}

/*
Список покупателя читается из базы один раз за запрос. null — ещё не читали.
*/
function &compareCacheSlot(): ?array
{
    static $ids = null;

    return $ids;
}

function resetCompareCache(): void
{
    $ids = &compareCacheSlot();
    $ids = null;
}

function getCompareIds(): array
{
    if (!isCustomer()) {
        return getSessionCompareIds();
    }

    $ids = &compareCacheSlot();
    $ids ??= getCompareProductIdsByUser(currentUserId());

    return $ids;
}

function getSessionCompareIds(): array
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

    if (isCustomer()) {
        $added = addUserCompareItem(currentUserId(), $productId, COMPARE_LIMIT);
        resetCompareCache();

        return $added ? 'added' : 'invalid';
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

    if (isCustomer()) {
        $removed = deleteUserCompareItem(currentUserId(), $productId);
        resetCompareCache();

        return $removed;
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
    if (isCustomer()) {
        clearUserCompareItems(currentUserId());
        resetCompareCache();

        return;
    }

    unset($_SESSION['compare']);
}

/*
Приводит список к переданному: на /compare из него уходят товары,
снятые с публикации.
*/
function syncCompareIds(array $validIds): void
{
    if (isCustomer()) {
        foreach (array_diff(getCompareIds(), array_map('intval', $validIds)) as $productId) {
            deleteUserCompareItem(currentUserId(), $productId);
        }
        resetCompareCache();

        return;
    }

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

/*
Объединяет сравнение из сессии со списком аккаунта: сначала товары из сессии,
затем сохранённые раньше, всего не больше COMPARE_LIMIT. Вызывается внутри
транзакции mergeGuestListsIntoAccount(). Снятые с публикации товары места
не занимают. Возвращает число товаров, которые не поместились.
*/
function mergeSessionCompare(int $userId): int
{
    $sessionIds = filterAvailableProductIds(getSessionCompareIds());
    if ($sessionIds === []) {
        return 0;
    }

    $accountIds = filterAvailableProductIds(getCompareProductIdsByUser($userId));
    $allIds     = array_values(array_unique([...$sessionIds, ...$accountIds]));
    $keepIds    = array_slice($allIds, 0, COMPARE_LIMIT);

    clearUserCompareItems($userId);
    foreach ($keepIds as $productId) {
        addUserCompareItem($userId, $productId, COMPARE_LIMIT);
    }

    return count($allIds) - count($keepIds);
}
