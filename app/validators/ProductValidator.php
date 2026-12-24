<?php

/*
Валидатор товара каталога. Не обращается к БД и ничего не выводит.
Флаги существования категории и уникальности slug/SKU передаёт контроллер.
*/

require_once ROOT . 'config/catalog.php';

function validateProductData(
    array $data,
    bool $categoryExists = true,
    bool $isSlugTaken = false,
    bool $isSkuTaken = false
): array {
    $errors = [];

    $name = trim((string)($data['name'] ?? ''));

    if ($name === '') {
        $errors['name'] = 'Введите название товара';
    } elseif (mb_strlen($name) > 200) {
        $errors['name'] = 'Название не длиннее 200 символов';
    }

    $categoryId = (int)($data['category_id'] ?? 0);

    if ($categoryId <= 0 || !$categoryExists) {
        $errors['category_id'] = 'Выберите существующую категорию';
    }

    $slug = trim((string)($data['slug'] ?? ''));

    if ($slug !== '') {
        if (mb_strlen($slug) > 200) {
            $errors['slug'] = 'URL-адрес не длиннее 200 символов';
        } elseif (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            $errors['slug'] = 'Только строчные латинские буквы, цифры и дефис';
        } elseif ($isSlugTaken) {
            $errors['slug'] = 'Товар с таким URL-адресом уже существует';
        }
    }

    $sku = trim((string)($data['sku'] ?? ''));

    if ($sku === '') {
        $errors['sku'] = 'Введите артикул (SKU)';
    } elseif (mb_strlen($sku) > 64) {
        $errors['sku'] = 'Артикул не длиннее 64 символов';
    } elseif ($isSkuTaken) {
        $errors['sku'] = 'Товар с таким артикулом уже существует';
    }

    $priceRaw = trim((string)($data['price'] ?? ''));

    if ($priceRaw === '' || !preg_match('/^\d+$/', $priceRaw) || (int)$priceRaw <= 0) {
        $errors['price'] = 'Укажите цену целым числом больше нуля';
    }

    $oldPriceRaw = trim((string)($data['old_price'] ?? ''));

    if ($oldPriceRaw !== '') {
        if (!preg_match('/^\d+$/', $oldPriceRaw) || (int)$oldPriceRaw <= 0) {
            $errors['old_price'] = 'Старая цена должна быть целым числом больше нуля';
        } elseif (!isset($errors['price']) && (int)$oldPriceRaw <= (int)$priceRaw) {
            $errors['old_price'] = 'Старая цена должна быть выше текущей цены';
        }
    }

    $weightRaw = trim((string)($data['weight_g'] ?? ''));

    if ($weightRaw !== '' && (!preg_match('/^\d+$/', $weightRaw) || (int)$weightRaw <= 0)) {
        $errors['weight_g'] = 'Вес в граммах должен быть положительным целым числом';
    }

    $volumeRaw = trim((string)($data['volume_l'] ?? ''));

    if ($volumeRaw !== '' && (!preg_match('/^\d+$/', $volumeRaw) || (int)$volumeRaw <= 0)) {
        $errors['volume_l'] = 'Объём в литрах должен быть положительным целым числом';
    }

    $waterproofRaw = trim((string)($data['waterproof_mm'] ?? ''));

    if ($waterproofRaw !== '' && !preg_match('/^\d+$/', $waterproofRaw)) {
        $errors['waterproof_mm'] = 'Водозащита в мм должна быть неотрицательным целым числом';
    }

    if (mb_strlen(trim((string)($data['material'] ?? ''))) > 160) {
        $errors['material'] = 'Материал не длиннее 160 символов';
    }

    if (mb_strlen(trim((string)($data['duration_days'] ?? ''))) > 80) {
        $errors['duration_days'] = 'Рекомендуемая длительность не длиннее 80 символов';
    }

    if (mb_strlen(trim((string)($data['short_description'] ?? ''))) > 600) {
        $errors['short_description'] = 'Краткое описание не длиннее 600 символов';
    }

    $isPublished = (string)($data['is_published'] ?? '0');

    if (!in_array($isPublished, ['0', '1'], true)) {
        $errors['is_published'] = 'Выберите корректный статус публикации';
    }

    $isFeatured = (string)($data['is_featured'] ?? '0');

    if (!in_array($isFeatured, ['0', '1'], true)) {
        $errors['is_featured'] = 'Выберите корректное значение флага «Хит продаж»';
    }

    $allowedSeasons = array_keys(PRODUCT_SEASONS);
    if (array_key_exists('seasons', $data)) {
        if (!is_array($data['seasons'])) {
            $errors['seasons'] = 'Выберите корректные сезоны';
        } else {
            foreach ($data['seasons'] as $season) {
                if (!is_string($season) || !in_array($season, $allowedSeasons, true)) {
                    $errors['seasons'] = 'Выберите корректные сезоны';
                    break;
                }
            }
        }
    }

    $allowedPurposes = array_keys(PRODUCT_PURPOSES);
    if (array_key_exists('purposes', $data)) {
        if (!is_array($data['purposes'])) {
            $errors['purposes'] = 'Выберите корректные назначения';
        } else {
            foreach ($data['purposes'] as $purpose) {
                if (!is_string($purpose) || !in_array($purpose, $allowedPurposes, true)) {
                    $errors['purposes'] = 'Выберите корректные назначения';
                    break;
                }
            }
        }
    }

    if (count($data['related_ids'] ?? []) > RELATED_PRODUCTS_LIMIT) {
        $errors['related_ids'] = 'Можно отметить не больше ' . RELATED_PRODUCTS_LIMIT . ' товаров';
    }

    return $errors;
}
