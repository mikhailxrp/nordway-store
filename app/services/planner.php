<?php

/*
Сервис умного планировщика экипировки NORDWAY (/planner):
нормализация GET-параметров, подбор комплекта по правилам из модели,
расчёт итоговой стоимости, веса и статуса бюджета, формирование чипов и ссылок.
SQL-запросов здесь нет — данные загружаются функциями app/models/planner.php.
*/

require_once ROOT . 'config/catalog.php';
require_once ROOT . 'app/models/planner.php';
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
            'has_rules'          => false,
            'slots'              => [],
            'missing_categories' => [],
            'selected_ids'       => [],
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

        $candidates = array_map('preparePlannerProduct', $rawCandidates);
        $primary    = $candidates[0];

        $selectedIds[] = $primary['id'];
        $buyTotal     += $primary['price'];
        $buyCount++;

        if ($primary['weight_num'] > 0) {
            $totalWeightG += $primary['weight_num'];
            $hasWeight     = true;
        }

        $slots[] = [
            'category_id'   => $categoryId,
            'category_name' => $categoryName,
            'category_slug' => $categorySlug,
            'catalog_url'   => $catalogUrl,
            'is_missing'    => false,
            'primary'       => $primary,
            'candidates'    => $candidates,
            'has_alts'      => count($candidates) > 1,
        ];
    }

    $budgetDiff   = $budget - $buyTotal;
    $isOverBudget = $buyTotal > $budget;

    return [
        'has_rules'          => true,
        'slots'              => $slots,
        'missing_categories' => $missingCategories,
        'selected_ids'       => $selectedIds,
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
