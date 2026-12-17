<?php

/*
Публичный планировщик экипировки:
    /planner → форма параметров путешествия и подобранный комплект.
*/

if (isset($segments[1])) {
    abort404();
}

require_once ROOT . 'config/catalog.php';
require_once ROOT . 'app/services/planner.php';

$params = normalizePlannerParams($_GET);
$kit    = buildPlannerKit($params);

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
