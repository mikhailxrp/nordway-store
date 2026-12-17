<?php

require_once ROOT . 'config/catalog.php';
require_once ROOT . 'app/models/categories.php';
require_once ROOT . 'app/models/planner.php';
require_once ROOT . 'app/validators/PlannerRuleValidator.php';

$categories  = getAllCategories();
$categoryIds = array_map(static fn (array $category): int => (int)$category['id'], $categories);

$errors = [];
$input  = [
    'category_id' => 0,
    'trip_type'   => PLANNER_DEFAULT_TRIP_TYPE,
    'seasons'     => [],
];

if (isPost()) {
    if (!verifyCsrfToken($_POST['_csrf'] ?? '')) {
        abort404();
    }

    $rawSeasons = $_POST['seasons'] ?? [];
    if (is_string($rawSeasons) && $rawSeasons !== '') {
        $rawSeasons = [$rawSeasons];
    }

    $seasons = [];
    if (is_array($rawSeasons)) {
        foreach ($rawSeasons as $season) {
            if (!is_string($season)) {
                continue;
            }
            $cleanSeason = trim($season);
            if ($cleanSeason !== '' && !in_array($cleanSeason, $seasons, true)) {
                $seasons[] = $cleanSeason;
            }
        }
    }

    $input = [
        'category_id' => (int)($_POST['category_id'] ?? 0),
        'trip_type'   => trim((string)($_POST['trip_type'] ?? '')),
        'seasons'     => $seasons,
    ];

    $duplicateSeasons = [];
    if (
        in_array($input['category_id'], $categoryIds, true)
        && array_key_exists($input['trip_type'], PRODUCT_PURPOSES)
    ) {
        foreach ($input['seasons'] as $season) {
            if (
                array_key_exists($season, PRODUCT_SEASONS)
                && isPlannerRuleTaken($input['category_id'], $input['trip_type'], $season)
            ) {
                $duplicateSeasons[] = $season;
            }
        }
    }

    $errors = validatePlannerRuleData($input, $categoryIds, $duplicateSeasons);

    if (empty($errors)) {
        foreach ($input['seasons'] as $season) {
            createPlannerRule($input['category_id'], $input['trip_type'], $season);
        }

        $addedCount = count($input['seasons']);
        $message    = $addedCount === 1
            ? 'Правило добавлено'
            : 'Добавлено правил: ' . $addedCount;

        setFlash('success', $message);
        redirectTo('admin/planner');
    }
}

$rules  = getAllPlannerRules();
$matrix = [];

foreach (PRODUCT_PURPOSES as $tripKey => $_tripLabel) {
    $matrix[$tripKey] = [];
    foreach (PRODUCT_SEASONS as $seasonKey => $_seasonLabel) {
        $matrix[$tripKey][$seasonKey] = [];
    }
}

foreach ($rules as $rule) {
    $tripKey   = (string)$rule['trip_type'];
    $seasonKey = (string)$rule['season'];

    if (isset($matrix[$tripKey][$seasonKey])) {
        $matrix[$tripKey][$seasonKey][] = $rule;
    }
}

renderTemplate('admin/pages/planner/list.tpl', [
    'categories'   => $categories,
    'matrix'       => $matrix,
    'rulesCount'   => count($rules),
    'purposesList' => PRODUCT_PURPOSES,
    'seasonsList'  => PRODUCT_SEASONS,
    'input'        => $input,
    'errors'       => $errors,
    'success'      => getFlash('success'),
    'error'        => getFlash('error'),
]);
