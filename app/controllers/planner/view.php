<?php

/*
Публичный планировщик экипировки:
    /planner              → подбор комплекта по правилам и GET-параметрам
    /planner?kit={slug}   → готовый экспертный комплект с параметрами и составом из БД
*/

if (isset($segments[1])) {
    abort404();
}

require_once ROOT . 'config/catalog.php';
require_once ROOT . 'app/services/planner.php';

$kitSlug = isset($_GET['kit']) && is_string($_GET['kit']) ? trim($_GET['kit']) : '';

if ($kitSlug !== '') {
    require_once ROOT . 'app/models/kits.php';

    $kitRecord = getAvailableKitBySlug($kitSlug);
    requireFound($kitRecord);

    $params = normalizePlannerParams([
        'trip_type'  => (string)$kitRecord['trip_type'],
        'season'     => (string)$kitRecord['season'],
        'experience' => (string)$kitRecord['experience'],
        'duration'   => (int)$kitRecord['duration'],
        'people'     => (string)$kitRecord['people'],
        'budget'     => (int)$kitRecord['budget'],
    ]);
    $kit = buildPresetPlannerKit($kitRecord, $params);
} else {
    $params = normalizePlannerParams($_GET);
    $kit    = buildPlannerKit($params);
}

renderTemplate('pages/planner/view.tpl', [
    'params'         => $params,
    'kit'            => $kit,
    'purposesList'   => PRODUCT_PURPOSES,
    'seasonsList'    => PRODUCT_SEASONS,
    'experienceList' => PLANNER_EXPERIENCE,
    'peopleList'     => PLANNER_PEOPLE,
    'durationBounds' => [
        'min' => PLANNER_DURATION_MIN,
        'max' => PLANNER_DURATION_MAX,
    ],
    'budgetBounds'   => [
        'min'  => PLANNER_BUDGET_MIN,
        'max'  => PLANNER_BUDGET_MAX,
        'step' => PLANNER_BUDGET_STEP,
    ],
]);
