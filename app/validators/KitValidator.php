<?php

/*
Валидатор готового комплекта экипировки.
Проверяет поля по белым спискам и границам из config/catalog.php и config/kits.php.
В базу не ходит: известные ID товаров передаются в $data['known_product_ids'].
*/

require_once ROOT . 'config/kits.php';

function validateKitData(array $data): array
{
    $errors = [];

    $title = trim((string)($data['title'] ?? ''));
    if ($title === '') {
        $errors['title'] = 'Введите название комплекта';
    } elseif (mb_strlen($title) > 200) {
        $errors['title'] = 'Название не длиннее 200 символов';
    }

    $slug = trim((string)($data['slug'] ?? ''));
    if ($slug !== '') {
        if (mb_strlen($slug) > 120) {
            $errors['slug'] = 'Псевдоним не длиннее 120 символов';
        } elseif (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            $errors['slug'] = 'Псевдоним: только латинские буквы, цифры и дефис';
        }
    }

    if (mb_strlen((string)($data['badge'] ?? '')) > 60) {
        $errors['badge'] = 'Бейдж не длиннее 60 символов';
    }

    if (mb_strlen((string)($data['description'] ?? '')) > 500) {
        $errors['description'] = 'Описание не длиннее 500 символов';
    }

    $tripType = (string)($data['trip_type'] ?? '');
    if (!array_key_exists($tripType, PRODUCT_PURPOSES)) {
        $errors['trip_type'] = 'Выберите тип маршрута из списка';
    }

    $season = (string)($data['season'] ?? '');
    if (!array_key_exists($season, PRODUCT_SEASONS)) {
        $errors['season'] = 'Выберите сезон из списка';
    }

    $experience = (string)($data['experience'] ?? '');
    if (!array_key_exists($experience, PLANNER_EXPERIENCE)) {
        $errors['experience'] = 'Выберите уровень опыта из списка';
    }

    $duration = (int)($data['duration'] ?? 0);
    if ($duration < PLANNER_DURATION_MIN || $duration > PLANNER_DURATION_MAX) {
        $errors['duration'] = 'Длительность — от ' . PLANNER_DURATION_MIN . ' до ' . PLANNER_DURATION_MAX . ' дней';
    }

    $people = (string)($data['people'] ?? '');
    if (!array_key_exists($people, PLANNER_PEOPLE)) {
        $errors['people'] = 'Выберите число участников из списка';
    }

    $budget = (int)($data['budget'] ?? 0);
    if ($budget < PLANNER_BUDGET_MIN || $budget > PLANNER_BUDGET_MAX) {
        $errors['budget'] = 'Бюджет — от ' . formatPrice(PLANNER_BUDGET_MIN) . ' до ' . formatPrice(PLANNER_BUDGET_MAX);
    }

    $status = (string)($data['status'] ?? 'draft');
    if (!in_array($status, ['draft', 'published'], true)) {
        $errors['status'] = 'Выберите корректный статус';
    }

    $sortOrder = (int)($data['sort_order'] ?? 0);
    if ($sortOrder < 0 || $sortOrder > 999) {
        $errors['sort_order'] = 'Порядок — число от 0 до 999';
    }

    $productIds = array_map('intval', (array)($data['product_ids'] ?? []));
    $knownIds   = array_map('intval', (array)($data['known_product_ids'] ?? []));

    if ($productIds === []) {
        $errors['product_ids'] = 'Выберите хотя бы один товар для комплекта';
    } elseif (count($productIds) !== count(array_unique($productIds))) {
        $errors['product_ids'] = 'Товар выбран дважды';
    } elseif (count($productIds) > KIT_PRODUCTS_LIMIT) {
        $errors['product_ids'] = 'В комплекте может быть не больше ' . KIT_PRODUCTS_LIMIT . ' товаров';
    } elseif (array_diff($productIds, $knownIds) !== []) {
        $errors['product_ids'] = 'Один из выбранных товаров не найден — обновите страницу';
    }

    return $errors;
}
