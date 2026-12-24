<?php

/*
Сервис избранного. Только здесь решается, где хранится список:
у покупателя — в user_favorites, у гостя и администратора — в сессии.
Список всегда отдаётся от новых к старым и читается один раз за запрос.
*/

require_once ROOT . 'app/models/favorites.php';
require_once ROOT . 'app/models/products.php';

const FAVORITES_LIMIT = 100;

/*
Кэш запроса: ['ids' => ?array, 'visible' => ?array].
*/
function &favoritesCacheSlot(): array
{
    static $cache = ['ids' => null, 'visible' => null];

    return $cache;
}

function resetFavoritesCache(): void
{
    $cache = &favoritesCacheSlot();
    $cache = ['ids' => null, 'visible' => null];
}

/*
ID из сессии, новые сверху. В самой сессии новые лежат в конце.
*/
function getSessionFavoriteIds(): array
{
    $raw = $_SESSION['favorites'] ?? [];
    if (!is_array($raw)) {
        return [];
    }

    $ids = array_filter(array_map('intval', $raw), static fn (int $id): bool => $id > 0);

    return array_slice(array_reverse(array_values(array_unique($ids))), 0, FAVORITES_LIMIT);
}

/*
Весь список, включая товары, снятые с публикации.
*/
function getFavoriteIds(): array
{
    $cache = &favoritesCacheSlot();

    if ($cache['ids'] === null) {
        $cache['ids'] = isCustomer()
            ? getFavoriteProductIdsByUser(currentUserId())
            : getSessionFavoriteIds();
    }

    return $cache['ids'];
}

/*
То, что видит покупатель: без снятых с публикации. В списке они остаются
и появятся снова, когда товар опубликуют.
*/
function getVisibleFavoriteIds(): array
{
    $cache = &favoritesCacheSlot();

    if ($cache['visible'] === null) {
        $cache['visible'] = filterAvailableProductIds(getFavoriteIds());
    }

    return $cache['visible'];
}

function isInFavorites(int $productId): bool
{
    return in_array($productId, getFavoriteIds(), true);
}

function getFavoritesCount(): int
{
    return count(getVisibleFavoriteIds());
}

/*
Возвращает статус: 'added', 'exists', 'limit' или 'invalid'.
*/
function addToFavorites(int $productId): string
{
    if ($productId <= 0) {
        return 'invalid';
    }

    if (isInFavorites($productId)) {
        return 'exists';
    }

    if (count(getFavoriteIds()) >= FAVORITES_LIMIT) {
        return 'limit';
    }

    if (isCustomer()) {
        $added = addUserFavorite(currentUserId(), $productId, FAVORITES_LIMIT);
        resetFavoritesCache();

        return $added ? 'added' : 'invalid';
    }

    $_SESSION['favorites'] = [...array_reverse(getSessionFavoriteIds()), $productId];
    resetFavoritesCache();

    return 'added';
}

function removeFromFavorites(int $productId): bool
{
    if (!isInFavorites($productId)) {
        return false;
    }

    if (isCustomer()) {
        $removed = deleteUserFavorite(currentUserId(), $productId);
        resetFavoritesCache();

        return $removed;
    }

    $rest = array_filter(
        array_reverse(getSessionFavoriteIds()),
        static fn (int $id): bool => $id !== $productId
    );

    if ($rest === []) {
        unset($_SESSION['favorites']);
    } else {
        $_SESSION['favorites'] = array_values($rest);
    }
    resetFavoritesCache();

    return true;
}

/*
Переносит избранное из сессии в аккаунт. Вызывается внутри транзакции
mergeGuestListsIntoAccount(). При переполнении остаются товары из сессии
и самые новые из аккаунта.
*/
function mergeSessionFavorites(int $userId): void
{
    $sessionIds = filterAvailableProductIds(getSessionFavoriteIds(), false);
    if ($sessionIds === []) {
        return;
    }

    $accountIds = getFavoriteProductIdsByUser($userId);
    $keepIds    = array_slice(array_values(array_unique([...$sessionIds, ...$accountIds])), 0, FAVORITES_LIMIT);

    foreach (array_diff($accountIds, $keepIds) as $productId) {
        deleteUserFavorite($userId, $productId);
    }

    // От старых к новым — порядок добавления сохраняется в rowid.
    foreach (array_reverse($sessionIds) as $productId) {
        addUserFavorite($userId, $productId, FAVORITES_LIMIT);
    }
}
