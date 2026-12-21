<?php

/*
Публичный планировщик экипировки:
    /planner              → подбор комплекта по правилам и GET-параметрам
    /planner?kit={slug}   → готовый экспертный комплект с параметрами и составом из БД
    /planner?trip={id}    → сохранённый проект покупателя (с пересчётом параметров без смены состава)
    /planner?draft=1      → черновик из сессии после входа/регистрации гостя или ошибки валидации
*/

require_once ROOT . 'config/catalog.php';
require_once ROOT . 'config/trips.php';
require_once ROOT . 'app/services/planner.php';
require_once ROOT . 'app/services/saved-trips.php';

$tripParam = isset($_GET['trip']) && is_scalar($_GET['trip']) ? trim((string)$_GET['trip']) : '';
$isDraft   = isset($_GET['draft']) && (string)$_GET['draft'] === '1';
$kitSlug   = isset($_GET['kit']) && is_string($_GET['kit']) ? trim($_GET['kit']) : '';

$saveModal = [
    'title'     => '',
    'notes'     => '',
    'save_mode' => 'new',
    'trip_id'   => 0,
    'kit_id'    => 0,
    'auto_open' => false,
];

if ($tripParam !== '') {
    $tripId = requireNumericId($tripParam);

    if (!isLoggedIn()) {
        rememberAuthReturnUrl();
        redirectTo('login');
    }

    if (!isCustomer()) {
        abort404();
    }

    require_once ROOT . 'app/models/saved-trips.php';
    $tripRecord = getSavedTripByIdForUser($tripId, currentUserId());
    requireFound($tripRecord);

    $baseParams = [
        'trip_type'  => (string)$tripRecord['trip_type'],
        'season'     => (string)$tripRecord['season'],
        'experience' => (string)$tripRecord['experience'],
        'duration'   => (int)$tripRecord['duration'],
        'people'     => (string)$tripRecord['people'],
        'budget'     => (int)$tripRecord['budget'],
    ];

    foreach (['trip_type', 'season', 'experience', 'duration', 'people', 'budget'] as $paramKey) {
        if (isset($_GET[$paramKey]) && is_scalar($_GET[$paramKey]) && trim((string)$_GET[$paramKey]) !== '') {
            $baseParams[$paramKey] = $_GET[$paramKey];
        }
    }

    $params = normalizePlannerParams($baseParams);
    $kit    = buildSavedTripPlannerKit($tripRecord, $params, currentUserId());

    $saveModal = [
        'title'     => (string)$tripRecord['title'],
        'notes'     => (string)$tripRecord['notes'],
        'save_mode' => 'update',
        'trip_id'   => (int)$tripRecord['id'],
        'kit_id'    => $tripRecord['kit_id'] !== null ? (int)$tripRecord['kit_id'] : 0,
        'auto_open' => false,
    ];
} elseif ($isDraft && ($draft = getTripDraft()) !== null) {
    $params       = normalizePlannerParams($draft['params'] ?? []);
    $existingTrip = null;
    $draftTripId  = (int)($draft['trip_id'] ?? 0);

    if (isCustomer() && $draftTripId > 0) {
        require_once ROOT . 'app/models/saved-trips.php';
        $foundTrip = getSavedTripByIdForUser($draftTripId, currentUserId());
        if ($foundTrip !== false) {
            $existingTrip = $foundTrip;
        }
    }

    $kit = buildDraftPlannerKit($draft, $params, $existingTrip);

    $saveModal = [
        'title'     => (string)($draft['title'] ?? ''),
        'notes'     => (string)($draft['notes'] ?? ''),
        'save_mode' => $existingTrip !== null && ($draft['save_mode'] ?? 'new') === 'update' ? 'update' : 'new',
        'trip_id'   => $existingTrip !== null ? (int)$existingTrip['id'] : 0,
        'kit_id'    => (int)($draft['kit_id'] ?? 0),
        'auto_open' => !isAdmin() && !empty($kit['selected_ids']),
    ];
} elseif ($kitSlug !== '') {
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

    $saveModal['title']  = (string)$kitRecord['title'];
    $saveModal['kit_id'] = (int)$kitRecord['id'];
} else {
    $params = normalizePlannerParams($_GET);
    $kit    = buildPlannerKit($params);

    $duration           = (int)$params['duration'];
    $saveModal['title'] = PRODUCT_PURPOSES[$params['trip_type']]
        . ', ' . mb_strtolower(PRODUCT_SEASONS[$params['season']])
        . ', ' . $duration . ' ' . pluralRu($duration, 'день', 'дня', 'дней');
}

$canSaveTrip = !isAdmin() && !empty($kit['selected_ids']);

renderTemplate('pages/planner/view.tpl', [
    'params'         => $params,
    'kit'            => $kit,
    'saveModal'      => $saveModal,
    'canSaveTrip'    => $canSaveTrip,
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
