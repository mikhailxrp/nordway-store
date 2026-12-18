<?php

/*
Валидатор — одна функция на сущность. Принимает уже подготовленный массив
(строки прогнаны через trim, числа приведены к int) и возвращает массив
ошибок вида ['поле' => 'сообщение']. Пустой массив = данные корректны.

Валидатор не пишет в БД, не редиректит и ничего не выводит.
*/

require_once ROOT . 'config/journal.php';

function validatePostData(array $data): array
{
    $errors = [];

    $title = trim((string)($data['title'] ?? ''));

    if ($title === '') {
        $errors['title'] = 'Введите заголовок';
    } elseif (mb_strlen($title) > 200) {
        $errors['title'] = 'Заголовок не длиннее 200 символов';
    }

    $status = (string)($data['status'] ?? 'draft');

    if (!in_array($status, ['draft', 'published'], true)) {
        $errors['status'] = 'Выберите корректный статус';
    }

    // Slug необязателен: пустой — сгенерируется из заголовка.
    // Задан вручную — проверяем допустимые символы.
    $slug = trim((string)($data['slug'] ?? ''));

    if ($slug !== '' && !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
        $errors['slug'] = 'Псевдоним: только латинские буквы, цифры и дефис';
    }

    if (mb_strlen((string)($data['excerpt'] ?? '')) > 400) {
        $errors['excerpt'] = 'Анонс не длиннее 400 символов';
    }

    // Поля журнала проверяются, только если форма их передала:
    // так валидатор остаётся пригодным и для старых вызовов.
    if (array_key_exists('rubric', $data) && !array_key_exists((string)$data['rubric'], POST_RUBRICS)) {
        $errors['rubric'] = 'Выберите рубрику из списка';
    }

    if (array_key_exists('trip_type', $data)) {
        $tripType = (string)$data['trip_type'];
        if ($tripType !== '' && !array_key_exists($tripType, PRODUCT_PURPOSES)) {
            $errors['trip_type'] = 'Выберите тип похода из списка';
        }
    }

    if (array_key_exists('position', $data)) {
        $position = (int)$data['position'];
        if ($position < 1 || $position > 999) {
            $errors['position'] = 'Позиция — число от 1 до 999';
        }
    }

    /*
    Товары статьи: $data['product_ids'] — выбранные ID,
    $data['known_product_ids'] — какие из них есть в базе (передаёт контроллер).
    */
    if (array_key_exists('product_ids', $data)) {
        $productIds = array_map('intval', (array)$data['product_ids']);
        $knownIds   = array_map('intval', (array)($data['known_product_ids'] ?? []));

        if (count($productIds) !== count(array_unique($productIds))) {
            $errors['product_ids'] = 'Товар выбран дважды';
        } elseif (count($productIds) > POST_PRODUCTS_LIMIT) {
            $errors['product_ids'] = 'К статье можно привязать не больше ' . POST_PRODUCTS_LIMIT . ' товаров';
        } elseif (array_diff($productIds, $knownIds) !== []) {
            $errors['product_ids'] = 'Один из выбранных товаров не найден — обновите страницу';
        }
    }

    if (array_key_exists('kit_id', $data) && $data['kit_id'] !== null && (int)$data['kit_id'] !== 0) {
        $kitId       = (int)$data['kit_id'];
        $knownKitIds = array_map('intval', (array)($data['known_kit_ids'] ?? []));

        if ($kitId < 1 || !in_array($kitId, $knownKitIds, true)) {
            $errors['kit_id'] = 'Выбранный комплект не найден — обновите страницу';
        }
    }

    return $errors;
}
