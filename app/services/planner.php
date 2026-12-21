<?php

/*
Сервис умного планировщика экипировки NORDWAY (/planner):
нормализация GET-параметров, подбор комплекта по правилам из модели,
расчёт итоговой стоимости, веса и статуса бюджета, формирование чипов и ссылок.
SQL-запросов здесь нет — данные загружаются функциями app/models/planner.php.
*/

require_once ROOT . 'config/catalog.php';
require_once ROOT . 'app/models/planner.php';
require_once ROOT . 'app/models/product-variants.php';
require_once ROOT . 'app/services/images.php';
require_once ROOT . 'app/services/cart.php';

if (!defined('PLANNER_ALTERNATIVES_LIMIT')) {
    define('PLANNER_ALTERNATIVES_LIMIT', 6);
}

function normalizePlannerParams(array $query): array
{
    $tripType = is_string($query['trip_type'] ?? null) ? trim($query['trip_type']) : '';
    if (!array_key_exists($tripType, PRODUCT_PURPOSES)) {
        $tripType = PLANNER_DEFAULT_TRIP_TYPE;
    }

    $season = is_string($query['season'] ?? null) ? trim($query['season']) : '';
    if (!array_key_exists($season, PRODUCT_SEASONS)) {
        $season = PLANNER_DEFAULT_SEASON;
    }

    $experience = is_string($query['experience'] ?? null) ? trim($query['experience']) : '';
    if (!array_key_exists($experience, PLANNER_EXPERIENCE)) {
        $experience = PLANNER_DEFAULT_EXPERIENCE;
    }

    $people = is_string($query['people'] ?? null) ? trim($query['people']) : '';
    if (!array_key_exists($people, PLANNER_PEOPLE)) {
        $people = PLANNER_DEFAULT_PEOPLE;
    }

    $rawDuration = $query['duration'] ?? null;
    if (is_scalar($rawDuration) && is_numeric((string)$rawDuration)) {
        $duration = (int)$rawDuration;
        $duration = max(PLANNER_DURATION_MIN, min(PLANNER_DURATION_MAX, $duration));
    } else {
        $duration = PLANNER_DURATION_DEFAULT;
    }

    $rawBudget = $query['budget'] ?? null;
    if (is_scalar($rawBudget) && is_numeric((string)$rawBudget)) {
        $budget = (int)$rawBudget;
        $budget = max(PLANNER_BUDGET_MIN, min(PLANNER_BUDGET_MAX, $budget));
        $steps  = (int)round(($budget - PLANNER_BUDGET_MIN) / PLANNER_BUDGET_STEP);
        $budget = PLANNER_BUDGET_MIN + ($steps * PLANNER_BUDGET_STEP);
        $budget = max(PLANNER_BUDGET_MIN, min(PLANNER_BUDGET_MAX, $budget));
    } else {
        $budget = PLANNER_BUDGET_DEFAULT;
    }

    return [
        'trip_type'  => $tripType,
        'season'     => $season,
        'experience' => $experience,
        'duration'   => $duration,
        'people'     => $people,
        'budget'     => $budget,
    ];
}

function buildPlannerQueryPath(array $params): string
{
    $query = http_build_query([
        'trip_type'  => $params['trip_type'],
        'season'     => $params['season'],
        'experience' => $params['experience'],
        'duration'   => $params['duration'],
        'people'     => $params['people'],
        'budget'     => $params['budget'],
    ], '', '&', PHP_QUERY_RFC3986);

    return '/planner?' . $query;
}

function buildPlannerChips(array $params): array
{
    $duration = (int)$params['duration'];

    return [
        PRODUCT_PURPOSES[$params['trip_type']],
        PRODUCT_SEASONS[$params['season']],
        $duration . ' ' . pluralRu($duration, 'день', 'дня', 'дней'),
        PLANNER_PEOPLE[$params['people']]['label'],
        PLANNER_EXPERIENCE[$params['experience']],
        'до ' . formatPrice((int)$params['budget']),
    ];
}

function buildPlannerKitTitle(array $params): string
{
    $tripLabel   = PRODUCT_PURPOSES[$params['trip_type']];
    $seasonLabel = mb_strtolower(PRODUCT_SEASONS[$params['season']]);
    $duration    = (int)$params['duration'];
    $daysWord    = pluralRu($duration, 'день', 'дня', 'дней');

    return 'Ваш комплект: ' . $tripLabel . ', ' . $seasonLabel . ', ' . $duration . ' ' . $daysWord;
}

function formatPlannerProductMeta(array $product): string
{
    $parts = [];

    if ($product['weight_g'] !== null && (int)$product['weight_g'] > 0) {
        $parts[] = formatWeightGrams((int)$product['weight_g']);
    }

    if ($product['volume_l'] !== null && (int)$product['volume_l'] > 0) {
        $parts[] = (int)$product['volume_l'] . ' л';
    }

    if ($product['waterproof_mm'] !== null && (int)$product['waterproof_mm'] > 0) {
        $parts[] = number_format((int)$product['waterproof_mm'], 0, '', ' ') . ' мм';
    }

    $material = trim((string)($product['material'] ?? ''));
    if ($material !== '') {
        $parts[] = $material;
    }

    if ($parts === []) {
        $short = trim((string)($product['short_description'] ?? ''));
        if ($short !== '') {
            return truncateText($short, 90);
        }
    }

    return implode(' / ', $parts);
}

/*
Подставляет цену и вес первого активного варианта товара (того же, который
POST /cart/add-kit кладёт в корзину). Если вес у варианта не задан, остаётся
вес самого товара. Используется для обычного подбора, готовых комплектов и альтернатив.
*/
function applyFirstActiveVariants(array $products): array
{
    if ($products === []) {
        return [];
    }

    $productIds       = array_map(static fn(array $row): int => (int)$row['id'], $products);
    $variantsByProdId = getFirstActiveVariantsByProductIds($productIds);

    foreach ($products as &$product) {
        $productId = (int)$product['id'];
        if (!isset($variantsByProdId[$productId])) {
            continue;
        }

        $variant          = $variantsByProdId[$productId];
        $product['price'] = (int)$variant['price'];

        if ($variant['weight_g'] !== null && (int)$variant['weight_g'] > 0) {
            $product['weight_g'] = (int)$variant['weight_g'];
        }
    }
    unset($product);

    return $products;
}

function preparePlannerProduct(array $product): array
{
    $thumb    = getImageVariant($product['cover_variants'] ?? null, 'thumb');
    $weightG  = $product['weight_g'] !== null ? (int)$product['weight_g'] : null;
    $weightOk = $weightG !== null && $weightG > 0;

    return [
        'id'            => (int)$product['id'],
        'name'          => (string)$product['name'],
        'slug'          => (string)$product['slug'],
        'url'           => HOST . 'product/' . rawurlencode((string)$product['slug']),
        'price'         => (int)$product['price'],
        'weight_g'      => $weightOk ? $weightG : null,
        'weight_num'    => $weightOk ? $weightG : 0,
        'meta'          => formatPlannerProductMeta($product),
        'is_featured'   => (int)$product['is_featured'] === 1,
        'thumb'         => $thumb,
        'thumb_src'     => $thumb !== null ? (string)$thumb['src'] : '',
        'thumb_srcset'  => $thumb !== null ? (string)$thumb['srcset'] : '',
    ];
}

function buildPlannerCategoryCatalogUrl(string $categorySlug, string $season, string $tripType): string
{
    $query = http_build_query([
        'season'  => [$season],
        'purpose' => [$tripType],
    ], '', '&', PHP_QUERY_RFC3986);

    return HOST . 'catalog/' . rawurlencode($categorySlug) . '?' . $query;
}

function buildPlannerKit(array $params): array
{
    $requiredCategories = getRequiredCategories($params['trip_type'], $params['season']);
    $budget             = (int)$params['budget'];

    if ($requiredCategories === []) {
        return [
            'mode'               => 'rules',
            'preset_kit'         => null,
            'saved_trip'         => null,
            'has_unpublished'    => false,
            'has_rules'          => false,
            'slots'              => [],
            'missing_categories' => [],
            'selected_ids'       => [],
            'cart_ids'           => [],
            'owned_ids'          => [],
            'summary'            => [
                'buy_total'      => 0,
                'buy_count'      => 0,
                'total_weight_g' => 0,
                'has_weight'     => false,
                'budget'         => $budget,
                'budget_diff'    => $budget,
                'over_budget_by' => 0,
                'is_over_budget' => false,
            ],
            'chips'              => buildPlannerChips($params),
            'title'              => buildPlannerKitTitle($params),
            'return_path'        => buildPlannerQueryPath($params),
        ];
    }

    $slots             = [];
    $missingCategories = [];
    $selectedIds       = [];
    $buyTotal          = 0;
    $buyCount          = 0;
    $totalWeightG      = 0;
    $hasWeight         = false;
    $candidateLimit    = 1 + PLANNER_ALTERNATIVES_LIMIT;

    foreach ($requiredCategories as $category) {
        $categoryId   = (int)$category['id'];
        $categoryName = (string)$category['name'];
        $categorySlug = (string)$category['slug'];
        $catalogUrl   = buildPlannerCategoryCatalogUrl($categorySlug, $params['season'], $params['trip_type']);

        $rawCandidates = getPlannerCandidates(
            $categoryId,
            $params['season'],
            $params['trip_type'],
            $candidateLimit
        );

        if ($rawCandidates === []) {
            $missingCategories[] = $categoryName;
            $slots[]             = [
                'category_id'   => $categoryId,
                'category_name' => $categoryName,
                'category_slug' => $categorySlug,
                'catalog_url'   => $catalogUrl,
                'is_missing'    => true,
                'primary'       => null,
                'candidates'    => [],
                'has_alts'      => false,
            ];
            continue;
        }

        $candidates = array_map('preparePlannerProduct', applyFirstActiveVariants($rawCandidates));
        $primary    = $candidates[0];

        $selectedIds[] = $primary['id'];
        $buyTotal     += $primary['price'];
        $buyCount++;

        if ($primary['weight_num'] > 0) {
            $totalWeightG += $primary['weight_num'];
            $hasWeight     = true;
        }

        $slots[] = [
            'slot_key'      => (string)$categoryId,
            'category_id'   => $categoryId,
            'category_name' => $categoryName,
            'category_slug' => $categorySlug,
            'catalog_url'   => $catalogUrl,
            'is_missing'    => false,
            'items'         => [
                [
                    'item_key'   => (string)$categoryId,
                    'primary'    => $primary,
                    'candidates' => $candidates,
                    'has_alts'   => count($candidates) > 1,
                ],
            ],
            'primary'       => $primary,
            'candidates'    => $candidates,
            'has_alts'      => count($candidates) > 1,
        ];
    }

    $budgetDiff   = $budget - $buyTotal;
    $isOverBudget = $buyTotal > $budget;

    return [
        'mode'               => 'rules',
        'preset_kit'         => null,
        'saved_trip'         => null,
        'has_unpublished'    => false,
        'has_rules'          => true,
        'slots'              => $slots,
        'missing_categories' => $missingCategories,
        'selected_ids'       => $selectedIds,
        'cart_ids'           => $selectedIds,
        'owned_ids'          => [],
        'summary'            => [
            'buy_total'      => $buyTotal,
            'buy_count'      => $buyCount,
            'total_weight_g' => $totalWeightG,
            'has_weight'     => $hasWeight,
            'budget'         => $budget,
            'budget_diff'    => $budgetDiff,
            'over_budget_by' => $isOverBudget ? ($buyTotal - $budget) : 0,
            'is_over_budget' => $isOverBudget,
        ],
        'chips'              => buildPlannerChips($params),
        'title'              => buildPlannerKitTitle($params),
        'return_path'        => buildPlannerQueryPath($params),
    ];
}

/*
Сборка комплекта планировщика из готового экспертного комплекта (?kit={slug}).
Позиции берутся из kit_products (только опубликованные), сгруппированные по категориям;
в одной категории может быть несколько позиций. Альтернативы — getPlannerCandidates()
плюс исходный товар позиции, чтобы к нему можно было вернуться.
*/
function buildPresetPlannerKit(array $kitRecord, array $params): array
{
    require_once ROOT . 'app/models/kits.php';

    $kitId            = (int)$kitRecord['id'];
    $rawProducts      = applyFirstActiveVariants(getKitPublishedProducts($kitId));
    $unpublishedCount = countKitUnpublishedProducts($kitId);
    $budget           = (int)$params['budget'];
    $candidateLimit   = 1 + PLANNER_ALTERNATIVES_LIMIT;

    $grouped          = [];
    $candidatesByCat  = [];
    $selectedIds      = [];
    $buyTotal         = 0;
    $buyCount         = 0;
    $totalWeightG     = 0;
    $hasWeight        = false;

    foreach ($rawProducts as $index => $rawProduct) {
        $categoryId   = (int)$rawProduct['category_id'];
        $categoryName = (string)$rawProduct['category_name'];
        $categorySlug = (string)$rawProduct['category_slug'];

        if (!isset($candidatesByCat[$categoryId])) {
            $catRaw = getPlannerCandidates(
                $categoryId,
                $params['season'],
                $params['trip_type'],
                $candidateLimit
            );
            $candidatesByCat[$categoryId] = array_map('preparePlannerProduct', applyFirstActiveVariants($catRaw));
        }

        $primary = preparePlannerProduct($rawProduct);

        // В список альтернатив включаем исходный товар комплекта, чтобы к нему можно было вернуться.
        $itemCandidates = $candidatesByCat[$categoryId];
        $hasPrimaryInAlts = false;
        foreach ($itemCandidates as $cand) {
            if ($cand['id'] === $primary['id']) {
                $hasPrimaryInAlts = true;
                break;
            }
        }
        if (!$hasPrimaryInAlts) {
            array_unshift($itemCandidates, $primary);
        }

        $selectedIds[] = $primary['id'];
        $buyTotal     += $primary['price'];
        $buyCount++;

        if ($primary['weight_num'] > 0) {
            $totalWeightG += $primary['weight_num'];
            $hasWeight     = true;
        }

        if (!isset($grouped[$categoryId])) {
            $grouped[$categoryId] = [
                'slot_key'      => (string)$categoryId,
                'category_id'   => $categoryId,
                'category_name' => $categoryName,
                'category_slug' => $categorySlug,
                'catalog_url'   => buildPlannerCategoryCatalogUrl($categorySlug, $params['season'], $params['trip_type']),
                'is_missing'    => false,
                'items'         => [],
                'has_alts'      => false,
            ];
        }

        $itemHasAlts = count($itemCandidates) > 1;
        $grouped[$categoryId]['items'][] = [
            'item_key'   => 'kit-' . $categoryId . '-' . $index,
            'primary'    => $primary,
            'candidates' => $itemCandidates,
            'has_alts'   => $itemHasAlts,
        ];
        if ($itemHasAlts) {
            $grouped[$categoryId]['has_alts'] = true;
        }
    }

    $budgetDiff   = $budget - $buyTotal;
    $isOverBudget = $buyTotal > $budget;

    return [
        'mode'               => 'kit',
        'preset_kit'         => [
            'id'          => $kitId,
            'slug'        => (string)$kitRecord['slug'],
            'title'       => (string)$kitRecord['title'],
            'badge'       => (string)$kitRecord['badge'],
            'description' => (string)$kitRecord['description'],
        ],
        'saved_trip'         => null,
        'has_unpublished'    => $unpublishedCount > 0,
        'has_rules'          => true,
        'slots'              => array_values($grouped),
        'missing_categories' => [],
        'selected_ids'       => $selectedIds,
        'cart_ids'           => $selectedIds,
        'owned_ids'          => [],
        'summary'            => [
            'buy_total'      => $buyTotal,
            'buy_count'      => $buyCount,
            'total_weight_g' => $totalWeightG,
            'has_weight'     => $hasWeight,
            'budget'         => $budget,
            'budget_diff'    => $budgetDiff,
            'over_budget_by' => $isOverBudget ? ($buyTotal - $budget) : 0,
            'is_over_budget' => $isOverBudget,
        ],
        'chips'              => buildPlannerChips($params),
        'title'              => 'Готовый комплект: ' . (string)$kitRecord['title'],
        'return_path'        => '/planner?kit=' . rawurlencode((string)$kitRecord['slug']),
    ];
}

/*
Общая сборка слотов, альтернатив и итогов из произвольного списка позиций
(используется для сохранённого проекта ?trip={id} и черновика ?draft=1).
Снятые с публикации товары помечаются is_unavailable и не входят в цену, вес, корзину и сохранение.
*/
function buildCustomPlannerPayload(array $rawItems, array $params, string $keyPrefix): array
{
    $budget         = (int)$params['budget'];
    $candidateLimit = 1 + PLANNER_ALTERNATIVES_LIMIT;

    $publishedRows = [];
    foreach ($rawItems as $rawItem) {
        if ((int)($rawItem['is_published'] ?? 1) === 1) {
            $publishedRows[(int)$rawItem['id']] = $rawItem;
        }
    }

    $pricedById = [];
    if ($publishedRows !== []) {
        foreach (applyFirstActiveVariants(array_values($publishedRows)) as $pricedRow) {
            $pricedById[(int)$pricedRow['id']] = $pricedRow;
        }
    }

    $grouped         = [];
    $candidatesByCat = [];
    $selectedIds     = [];
    $cartIds         = [];
    $ownedIds        = [];
    $buyTotal        = 0;
    $buyCount        = 0;
    $totalWeightG    = 0;
    $hasWeight       = false;
    $hasUnpublished  = false;

    foreach ($rawItems as $index => $rawItem) {
        $categoryId    = (int)$rawItem['category_id'];
        $categoryName  = (string)$rawItem['category_name'];
        $categorySlug  = (string)$rawItem['category_slug'];
        $isPublished   = (int)($rawItem['is_published'] ?? 1) === 1;
        $isOwned       = $isPublished && !empty($rawItem['already_owned']);

        if (!isset($grouped[$categoryId])) {
            $grouped[$categoryId] = [
                'slot_key'      => (string)$categoryId,
                'category_id'   => $categoryId,
                'category_name' => $categoryName,
                'category_slug' => $categorySlug,
                'catalog_url'   => buildPlannerCategoryCatalogUrl($categorySlug, $params['season'], $params['trip_type']),
                'is_missing'    => false,
                'items'         => [],
                'has_alts'      => false,
            ];
        }

        if (!$isPublished) {
            $hasUnpublished = true;
            $grouped[$categoryId]['items'][] = [
                'item_key'       => $keyPrefix . '-' . $categoryId . '-' . $index,
                'primary'        => preparePlannerProduct($rawItem),
                'candidates'     => [],
                'has_alts'       => false,
                'is_owned'       => false,
                'is_unavailable' => true,
            ];
            continue;
        }

        $productId = (int)$rawItem['id'];
        $pricedRow = $pricedById[$productId] ?? $rawItem;
        $primary   = preparePlannerProduct($pricedRow);

        if (!isset($candidatesByCat[$categoryId])) {
            $catRaw = getPlannerCandidates(
                $categoryId,
                $params['season'],
                $params['trip_type'],
                $candidateLimit
            );
            $candidatesByCat[$categoryId] = array_map('preparePlannerProduct', applyFirstActiveVariants($catRaw));
        }

        $itemCandidates   = $candidatesByCat[$categoryId];
        $hasPrimaryInAlts = false;
        foreach ($itemCandidates as $cand) {
            if ($cand['id'] === $primary['id']) {
                $hasPrimaryInAlts = true;
                break;
            }
        }
        if (!$hasPrimaryInAlts) {
            array_unshift($itemCandidates, $primary);
        }

        $selectedIds[] = $primary['id'];
        if ($primary['weight_num'] > 0) {
            $totalWeightG += $primary['weight_num'];
            $hasWeight     = true;
        }

        if ($isOwned) {
            $ownedIds[] = $primary['id'];
        } else {
            $cartIds[] = $primary['id'];
            $buyTotal += $primary['price'];
            $buyCount++;
        }

        $itemHasAlts = count($itemCandidates) > 1;
        $grouped[$categoryId]['items'][] = [
            'item_key'       => $keyPrefix . '-' . $categoryId . '-' . $index,
            'primary'        => $primary,
            'candidates'     => $itemCandidates,
            'has_alts'       => $itemHasAlts,
            'is_owned'       => $isOwned,
            'is_unavailable' => false,
        ];
        if ($itemHasAlts) {
            $grouped[$categoryId]['has_alts'] = true;
        }
    }

    $budgetDiff   = $budget - $buyTotal;
    $isOverBudget = $buyTotal > $budget;

    return [
        'has_unpublished' => $hasUnpublished,
        'slots'           => array_values($grouped),
        'selected_ids'    => $selectedIds,
        'cart_ids'        => $cartIds,
        'owned_ids'       => $ownedIds,
        'summary'         => [
            'buy_total'      => $buyTotal,
            'buy_count'      => $buyCount,
            'total_weight_g' => $totalWeightG,
            'has_weight'     => $hasWeight,
            'budget'         => $budget,
            'budget_diff'    => $budgetDiff,
            'over_budget_by' => $isOverBudget ? ($buyTotal - $budget) : 0,
            'is_over_budget' => $isOverBudget,
        ],
    ];
}

/*
Сборка планировщика для сохранённого проекта (?trip={id}).
*/
function buildSavedTripPlannerKit(array $tripRecord, array $params, int $userId): array
{
    require_once ROOT . 'app/models/saved-trips.php';

    $tripId   = (int)$tripRecord['id'];
    $rawItems = getSavedTripItems($tripId, $userId);
    $payload  = buildCustomPlannerPayload($rawItems, $params, 'trip');

    return [
        'mode'               => 'trip',
        'preset_kit'         => null,
        'saved_trip'         => [
            'id'         => $tripId,
            'kit_id'     => $tripRecord['kit_id'] !== null ? (int)$tripRecord['kit_id'] : 0,
            'title'      => (string)$tripRecord['title'],
            'notes'      => (string)$tripRecord['notes'],
            'updated_at' => (string)$tripRecord['updated_at'],
        ],
        'has_unpublished'    => $payload['has_unpublished'],
        'has_rules'          => true,
        'slots'              => $payload['slots'],
        'missing_categories' => [],
        'selected_ids'       => $payload['selected_ids'],
        'cart_ids'           => $payload['cart_ids'],
        'owned_ids'          => $payload['owned_ids'],
        'summary'            => $payload['summary'],
        'chips'              => buildPlannerChips($params),
        'title'              => (string)$tripRecord['title'],
        'return_path'        => '/planner?trip=' . $tripId,
    ];
}

/*
Сборка планировщика из черновика в сессии (?draft=1): возврат гостя после входа/регистрации
или возврат после ошибки валидации с тем же набором и отметками.
*/
function buildDraftPlannerKit(array $draft, array $params, ?array $existingTrip = null): array
{
    require_once ROOT . 'app/models/saved-trips.php';

    $productIds = array_values(array_unique(array_filter(array_map('intval', $draft['product_ids'] ?? []), static fn(int $id): bool => $id > 0)));
    $ownedMap   = array_flip(array_map('intval', $draft['owned_ids'] ?? []));
    $rawItems   = getPublishedPlannerProductsByIds($productIds);

    foreach ($rawItems as &$item) {
        $item['already_owned'] = isset($ownedMap[(int)$item['id']]) ? 1 : 0;
    }
    unset($item);

    $payload   = buildCustomPlannerPayload($rawItems, $params, 'draft');
    $draftTitle = trim((string)($draft['title'] ?? ''));

    return [
        'mode'               => $existingTrip !== null ? 'trip' : 'draft',
        'preset_kit'         => null,
        'saved_trip'         => $existingTrip !== null ? [
            'id'         => (int)$existingTrip['id'],
            'kit_id'     => $existingTrip['kit_id'] !== null ? (int)$existingTrip['kit_id'] : 0,
            'title'      => (string)$existingTrip['title'],
            'notes'      => (string)$existingTrip['notes'],
            'updated_at' => (string)$existingTrip['updated_at'],
        ] : null,
        'has_unpublished'    => count($rawItems) < count($productIds),
        'has_rules'          => true,
        'slots'              => $payload['slots'],
        'missing_categories' => [],
        'selected_ids'       => $payload['selected_ids'],
        'cart_ids'           => $payload['cart_ids'],
        'owned_ids'          => $payload['owned_ids'],
        'summary'            => $payload['summary'],
        'chips'              => buildPlannerChips($params),
        'title'              => $draftTitle !== '' ? $draftTitle : buildPlannerKitTitle($params),
        'return_path'        => '/planner?draft=1',
    ];
}
