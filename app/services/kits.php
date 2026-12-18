<?php

/*
Сервис витрины готовых комплектов: расчёт цены, веса, числа позиций,
обложки и миниатюр товаров для главной страницы и блока в статье журнала.
Цена и вес считаются через applyFirstActiveVariants() из app/services/planner.php,
чтобы сумма совпадала на главной, в статье, в планировщике и в корзине.
*/

require_once ROOT . 'config/kits.php';
require_once ROOT . 'app/models/kits.php';
require_once ROOT . 'app/services/planner.php';
require_once ROOT . 'app/services/images.php';
require_once ROOT . 'app/services/cart.php';

function prepareKitCard(array $kit): array
{
    $rawProducts = getKitPublishedProducts((int)$kit['id']);
    $products    = applyFirstActiveVariants($rawProducts);

    $totalPrice   = 0;
    $totalWeightG = 0;
    $hasWeight    = false;
    $productIds   = [];
    $preparedItems = [];

    foreach ($products as $product) {
        $price   = (int)$product['price'];
        $weightG = $product['weight_g'] !== null ? (int)$product['weight_g'] : 0;

        $totalPrice  += $price;
        $productIds[] = (int)$product['id'];

        if ($weightG > 0) {
            $totalWeightG += $weightG;
            $hasWeight     = true;
        }

        $preparedItems[] = [
            'id'    => (int)$product['id'],
            'name'  => (string)$product['name'],
            'url'   => HOST . 'product/' . rawurlencode((string)$product['slug']),
            'thumb' => getImageVariant($product['cover_variants'] ?? null, 'thumb'),
        ];
    }

    $duration    = (int)$kit['duration'];
    $itemsCount  = count($products);
    $tripLabel   = (string)(PRODUCT_PURPOSES[$kit['trip_type']] ?? $kit['trip_type']);
    $seasonLabel = (string)(PRODUCT_SEASONS[$kit['season']] ?? $kit['season']);
    $peopleLabel = (string)(PLANNER_PEOPLE[$kit['people']]['label'] ?? $kit['people']);

    return [
        'id'             => (int)$kit['id'],
        'slug'           => (string)$kit['slug'],
        'title'          => (string)$kit['title'],
        'description'    => (string)$kit['description'],
        'badge'          => (string)$kit['badge'],
        'duration'       => $duration,
        'duration_label' => 'Комплект на ' . $duration . ' ' . pluralRu($duration, 'день', 'дня', 'дней'),
        'total_price'    => $totalPrice,
        'total_weight_g' => $totalWeightG,
        'has_weight'     => $hasWeight,
        'weight_label'   => $hasWeight ? formatWeightGrams($totalWeightG) : '',
        'items_count'    => $itemsCount,
        'items_label'    => $itemsCount . ' ' . pluralRu($itemsCount, 'позиция', 'позиции', 'позиций'),
        'product_ids'    => $productIds,
        'products'       => $preparedItems,
        'cover'          => getImageVariant($kit['cover_variants'] ?? null, 'card'),
        'planner_url'    => HOST . 'planner?kit=' . rawurlencode((string)$kit['slug']),
        'chips'          => [
            $tripLabel,
            $seasonLabel,
            $duration . ' ' . pluralRu($duration, 'день', 'дня', 'дней'),
            $peopleLabel,
        ],
    ];
}

function getHomeKitCards(int $limit = HOME_KITS_LIMIT): array
{
    $kits = getAvailableKits($limit);

    return array_map('prepareKitCard', $kits);
}

function getArticleKitCard(?int $kitId): ?array
{
    if ($kitId === null || $kitId < 1) {
        return null;
    }

    $kit = getAvailableKitById($kitId);
    if ($kit === false) {
        return null;
    }

    return prepareKitCard($kit);
}
