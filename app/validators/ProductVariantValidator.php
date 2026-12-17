<?php

/*
Валидатор и разбор строк вариантов товара. Не обращается к БД.
Контроллер передаёт список уже занятых в БД артикулов ($takenSkus).
*/

function parseProductVariantsPost(array $post): array
{
    $ids       = is_array($post['variant_id'] ?? null) ? $post['variant_id'] : [];
    $sizes     = is_array($post['variant_size'] ?? null) ? $post['variant_size'] : [];
    $colors    = is_array($post['variant_color'] ?? null) ? $post['variant_color'] : [];
    $colorHex  = is_array($post['variant_color_hex'] ?? null) ? $post['variant_color_hex'] : [];
    $skus      = is_array($post['variant_sku'] ?? null) ? $post['variant_sku'] : [];
    $prices    = is_array($post['variant_price'] ?? null) ? $post['variant_price'] : [];
    $oldPrices = is_array($post['variant_old_price'] ?? null) ? $post['variant_old_price'] : [];
    $weights   = is_array($post['variant_weight'] ?? null) ? $post['variant_weight'] : [];
    $volumes   = is_array($post['variant_volume'] ?? null) ? $post['variant_volume'] : [];
    $actives   = is_array($post['variant_active'] ?? null) ? $post['variant_active'] : [];

    $count = max(
        count($ids),
        count($sizes),
        count($colors),
        count($colorHex),
        count($skus),
        count($prices),
        count($oldPrices),
        count($weights),
        count($volumes),
        count($actives)
    );

    $rows = [];

    for ($i = 0; $i < $count; $i++) {
        $row = [
            'id'         => is_scalar($ids[$i] ?? null) ? trim((string)$ids[$i]) : '',
            'size_label' => is_scalar($sizes[$i] ?? null) ? trim((string)$sizes[$i]) : '',
            'color_name' => is_scalar($colors[$i] ?? null) ? trim((string)$colors[$i]) : '',
            'color_hex'  => is_scalar($colorHex[$i] ?? null) ? strtoupper(trim((string)$colorHex[$i])) : '',
            'sku'        => is_scalar($skus[$i] ?? null) ? trim((string)$skus[$i]) : '',
            'price'      => is_scalar($prices[$i] ?? null) ? trim((string)$prices[$i]) : '',
            'old_price'  => is_scalar($oldPrices[$i] ?? null) ? trim((string)$oldPrices[$i]) : '',
            'weight_g'   => is_scalar($weights[$i] ?? null) ? trim((string)$weights[$i]) : '',
            'volume_l'   => is_scalar($volumes[$i] ?? null) ? trim((string)$volumes[$i]) : '',
            'is_active'  => is_scalar($actives[$i] ?? null) ? trim((string)$actives[$i]) : '1',
        ];

        $isEmpty = $row['size_label'] === ''
            && $row['color_name'] === ''
            && $row['color_hex'] === ''
            && $row['sku'] === ''
            && $row['price'] === ''
            && $row['old_price'] === ''
            && $row['weight_g'] === ''
            && $row['volume_l'] === '';

        if ($isEmpty) {
            continue;
        }

        $rows[] = $row;
    }

    return $rows;
}

function validateProductVariantsData(array $rows, string $productSku, array $takenSkus = []): array
{
    $errors          = [];
    $seenSkus        = [];
    $seenPairs       = [];
    $takenSkusLookup = array_flip($takenSkus);

    foreach ($rows as $index => $row) {
        $rowErrors = [];

        $sizeLabel = (string)($row['size_label'] ?? '');
        $colorName = (string)($row['color_name'] ?? '');
        $colorHex  = (string)($row['color_hex'] ?? '');
        $sku       = (string)($row['sku'] ?? '');
        $priceRaw  = (string)($row['price'] ?? '');
        $oldRaw    = (string)($row['old_price'] ?? '');
        $weightRaw = (string)($row['weight_g'] ?? '');
        $volumeRaw = (string)($row['volume_l'] ?? '');
        $isActive  = (string)($row['is_active'] ?? '1');

        if ($sizeLabel === '' && $colorName === '') {
            $rowErrors['size_label'] = 'Укажите объём/размер или цвет';
        }

        if (mb_strlen($sizeLabel) > 64) {
            $rowErrors['size_label'] = 'Объём/размер не длиннее 64 символов';
        }

        if (mb_strlen($colorName) > 64) {
            $rowErrors['color_name'] = 'Название цвета не длиннее 64 символов';
        }

        if ($sizeLabel !== '' || $colorName !== '') {
            $pairKey = mb_strtolower($sizeLabel) . "\0" . mb_strtolower($colorName);
            if (isset($seenPairs[$pairKey])) {
                $rowErrors['size_label'] = 'Сочетание объёма/размера и цвета уже есть у этого товара';
            } else {
                $seenPairs[$pairKey] = true;
            }
        }

        if ($colorHex !== '' && !preg_match('/^#[0-9A-Fa-f]{6}$/', $colorHex)) {
            $rowErrors['color_hex'] = 'Укажите HEX в формате #RRGGBB';
        }

        if ($sku === '') {
            $rowErrors['sku'] = 'Введите артикул варианта';
        } elseif (mb_strlen($sku) > 64) {
            $rowErrors['sku'] = 'Артикул не длиннее 64 символов';
        } elseif ($productSku !== '' && $sku === $productSku) {
            $rowErrors['sku'] = 'Артикул варианта совпадает с артикулом товара';
        } elseif (isset($seenSkus[$sku])) {
            $rowErrors['sku'] = 'Артикул повторяется в списке вариантов';
        } elseif (isset($takenSkusLookup[$sku])) {
            $rowErrors['sku'] = 'Артикул уже используется другим товаром или вариантом';
        } else {
            $seenSkus[$sku] = true;
        }

        if ($priceRaw === '' || !preg_match('/^\d+$/', $priceRaw) || (int)$priceRaw <= 0) {
            $rowErrors['price'] = 'Укажите цену целым числом больше нуля';
        }

        if ($oldRaw !== '') {
            if (!preg_match('/^\d+$/', $oldRaw) || (int)$oldRaw <= 0) {
                $rowErrors['old_price'] = 'Старая цена должна быть целым числом больше нуля';
            } elseif (!isset($rowErrors['price']) && (int)$oldRaw <= (int)$priceRaw) {
                $rowErrors['old_price'] = 'Старая цена должна быть выше цены';
            }
        }

        if ($weightRaw !== '' && (!preg_match('/^\d+$/', $weightRaw) || (int)$weightRaw <= 0)) {
            $rowErrors['weight_g'] = 'Вес в граммах должен быть положительным целым числом';
        }

        if ($volumeRaw !== '' && (!preg_match('/^\d+$/', $volumeRaw) || (int)$volumeRaw <= 0)) {
            $rowErrors['volume_l'] = 'Объём в литрах должен быть положительным целым числом';
        }

        if (!in_array($isActive, ['0', '1'], true)) {
            $rowErrors['is_active'] = 'Выберите корректный статус варианта';
        }

        if ($rowErrors !== []) {
            $errors[$index] = $rowErrors;
        }
    }

    return $errors;
}
