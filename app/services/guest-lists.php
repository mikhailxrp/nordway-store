<?php

/*
Перенос списков гостя (избранное и сравнение) из сессии в аккаунт покупателя.
Вызывается сразу после loginUser() при входе, регистрации и сбросе пароля.
*/

require_once ROOT . 'app/services/favorites.php';
require_once ROOT . 'app/services/compare.php';

/*
Для администратора ничего не делает. Запись — одной транзакцией; если она
не удалась, вход не прерывается, а списки остаются в сессии до следующего входа.
Возвращает число товаров, не поместившихся в сравнение.
*/
function mergeGuestListsIntoAccount(): int
{
    if (!isCustomer()) {
        return 0;
    }

    $pdo = getDB();
    $pdo->beginTransaction();

    try {
        mergeSessionFavorites(currentUserId());
        $droppedCount = mergeSessionCompare(currentUserId());
        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        error_log('Перенос списков гостя не выполнен: ' . $exception->getMessage());

        return 0;
    }

    unset($_SESSION['favorites'], $_SESSION['compare']);
    resetFavoritesCache();
    resetCompareCache();

    return $droppedCount;
}

/*
Сообщение после входа о том, что в сравнение поместилось не всё.
Пустая строка — сообщать нечего.
*/
function buildCompareMergeNotice(int $droppedCount): string
{
    if ($droppedCount <= 0) {
        return '';
    }

    return 'В сравнении осталось ' . COMPARE_LIMIT . ' '
        . pluralRu(COMPARE_LIMIT, 'товар', 'товара', 'товаров') . ', более старые убраны.';
}
