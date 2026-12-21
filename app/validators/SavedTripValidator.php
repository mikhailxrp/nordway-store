<?php

/*
Валидатор данных сохранённого проекта путешествия (/planner/save).
Не выполняет SQL — проверяет формат, длины, состав и переданные из модели факты.
*/

require_once ROOT . 'config/trips.php';

function validateSavedTripData(array $data): array
{
    $errors = [];

    $title = trim((string)($data['title'] ?? ''));
    if ($title === '') {
        $errors['title'] = 'Введите название проекта';
    } elseif (mb_strlen($title) > SAVED_TRIP_TITLE_MAX) {
        $errors['title'] = 'Название проекта — не длиннее ' . SAVED_TRIP_TITLE_MAX . ' символов';
    }

    $notes = (string)($data['notes'] ?? '');
    if (mb_strlen($notes) > SAVED_TRIP_NOTES_MAX) {
        $errors['notes'] = 'Заметка — не длиннее ' . SAVED_TRIP_NOTES_MAX . ' символов';
    }

    $saveMode = (string)($data['save_mode'] ?? 'new');
    if (!in_array($saveMode, ['new', 'update'], true)) {
        $errors['save_mode'] = 'Некорректный режим сохранения';
    }

    $rawProductIds = $data['product_ids'] ?? [];
    if (!is_array($rawProductIds)) {
        $rawProductIds = [];
    }

    $productIds = [];
    $hasDuplicate = false;
    foreach ($rawProductIds as $rawId) {
        $id = (int)$rawId;
        if ($id <= 0) {
            continue;
        }
        if (in_array($id, $productIds, true)) {
            $hasDuplicate = true;
            continue;
        }
        $productIds[] = $id;
    }

    if ($hasDuplicate) {
        $errors['product_ids'] = 'В составе проекта не должно быть повторяющихся товаров';
    } elseif (count($productIds) < SAVED_TRIP_ITEMS_MIN) {
        $errors['product_ids'] = 'Добавьте в проект хотя бы одну доступную позицию';
    } elseif (count($productIds) > SAVED_TRIP_ITEMS_MAX) {
        $errors['product_ids'] = 'В проекте может быть не больше ' . SAVED_TRIP_ITEMS_MAX . ' позиций';
    }

    $rawOwnedIds = $data['owned_ids'] ?? [];
    if (!is_array($rawOwnedIds)) {
        $rawOwnedIds = [];
    }

    foreach ($rawOwnedIds as $rawOwnedId) {
        $ownedId = (int)$rawOwnedId;
        if ($ownedId <= 0 || !in_array($ownedId, $productIds, true)) {
            $errors['owned_ids'] = 'Отметки «Уже есть» должны относиться к товарам проекта';
            break;
        }
    }

    return $errors;
}
