<?php

/*
Блок «С этим товаром берут»: набор карточек для страницы товара и корзины
и разбор отметок из формы товара.
*/

require_once ROOT . 'config/catalog.php';
require_once ROOT . 'app/models/kits.php';
require_once ROOT . 'app/models/products.php';
require_once ROOT . 'app/models/related-products.php';
require_once ROOT . 'app/services/images.php';
require_once ROOT . 'app/services/reviews.php';

/*
Карточки блока для одного товара или для всех товаров корзины:
сначала отмеченные вручную, затем автоподбор — пока не наберётся RELATED_PRODUCTS_SHOWN.
*/
function getRelatedProductCards(array $sourceIds): array
{
    $sourceIds = array_values(array_unique(array_map('intval', $sourceIds)));

    if ($sourceIds === []) {
        return [];
    }

    $selected = array_slice(findManualRelatedProducts($sourceIds), 0, RELATED_PRODUCTS_SHOWN);

    if (count($selected) < RELATED_PRODUCTS_SHOWN) {
        $selected = fillRelatedProducts($selected, findAutoRelatedProducts($sourceIds));
    }

    return prepareRelatedProductCards(array_map('intval', array_column($selected, 'id')));
}

/*
Добирает набор кандидатами: сначала по одному из категорий, которых в наборе ещё нет,
повторы категорий — только если иначе не хватает.
*/
function fillRelatedProducts(array $selected, array $candidates): array
{
    $usedIds        = array_flip(array_column($selected, 'id'));
    $usedCategories = array_flip(array_column($selected, 'category_id'));

    foreach ([true, false] as $onlyNewCategories) {
        foreach ($candidates as $candidate) {
            if (count($selected) >= RELATED_PRODUCTS_SHOWN) {
                return $selected;
            }

            if (isset($usedIds[$candidate['id']])) {
                continue;
            }

            if ($onlyNewCategories && isset($usedCategories[$candidate['category_id']])) {
                continue;
            }

            $selected[]                                = $candidate;
            $usedIds[$candidate['id']]                 = true;
            $usedCategories[$candidate['category_id']] = true;
        }
    }

    return $selected;
}

function prepareRelatedProductCards(array $productIds): array
{
    $productsById = getPublishedProductsByIds($productIds);
    $cards        = [];

    foreach ($productIds as $productId) {
        if (!isset($productsById[$productId])) {
            continue;
        }

        $product          = $productsById[$productId];
        $product['cover'] = getImageVariant($product['cover_variants'], 'card');
        $cards[]          = $product;
    }

    return attachProductRatings($cards);
}

/*
ID из чекбоксов формы: без повторов, удалённых товаров и самого товара.
Порядок формы сохраняется — он становится sort_order.
*/
function parseRelatedProductIds(mixed $raw, int $productId = 0): array
{
    if (!is_array($raw)) {
        return [];
    }

    $ids = [];
    foreach ($raw as $value) {
        $id = is_scalar($value) ? (int)$value : 0;
        if ($id > 0 && $id !== $productId) {
            $ids[$id] = $id;
        }
    }

    return array_values(array_intersect($ids, filterExistingKitProductIds($ids)));
}

/*
Товары для чекбоксов формы, сгруппированные по категориям, без редактируемого.
*/
function getRelatedProductGroups(int $productId = 0): array
{
    $groups = [];

    foreach (getProductsForKitPicker() as $categoryName => $products) {
        $products = array_filter($products, static fn (array $row): bool => (int)$row['id'] !== $productId);

        if ($products !== []) {
            $groups[$categoryName] = array_values($products);
        }
    }

    return $groups;
}
