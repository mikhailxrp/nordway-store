<?php

/*
Сохранение проекта путешествия (POST /planner/save).
Покупатель — сохраняет в saved_trips / saved_trip_items и переходит на /planner?trip={id}.
Гость — валидирует данные, кладёт черновик в $_SESSION['trip_draft'] и уходит на /login.
Администратор — 404.
*/

require_once ROOT . 'config/trips.php';
require_once ROOT . 'app/models/saved-trips.php';
require_once ROOT . 'app/models/kits.php';
require_once ROOT . 'app/validators/SavedTripValidator.php';
require_once ROOT . 'app/services/planner.php';
require_once ROOT . 'app/services/saved-trips.php';

if (!isPost() || !verifyCsrfToken($_POST['_csrf'] ?? '')) {
    abort404();
}

if (isAdmin()) {
    abort404();
}

$title      = trim((string)($_POST['title'] ?? ''));
$notes      = postText('notes');
$saveMode   = trim((string)($_POST['save_mode'] ?? 'new'));
$tripId     = max(0, (int)($_POST['trip_id'] ?? 0));
$kitId      = max(0, (int)($_POST['kit_id'] ?? 0));
$params     = normalizePlannerParams($_POST);
$productIds = extractPostIntList($_POST['product_id'] ?? []);
$ownedIds   = extractPostIntList($_POST['owned_id'] ?? []);

// Если обновляется существующий проект — сразу проверяем владельца (чужой/несуществующий → 404).
if (isCustomer() && $saveMode === 'update') {
    if ($tripId <= 0 || getSavedTripByIdForUser($tripId, currentUserId()) === false) {
        abort404();
    }
}

$errors = validateSavedTripData([
    'title'       => $title,
    'notes'       => $notes,
    'save_mode'   => $saveMode,
    'product_ids' => $productIds,
    'owned_ids'   => $ownedIds,
]);

if (!isset($errors['product_ids'])) {
    $publishedProducts = getPublishedPlannerProductsByIds($productIds);
    if (count($publishedProducts) !== count($productIds)) {
        $errors['product_ids'] = 'Часть выбранных товаров больше не продаётся. Обновите страницу и сохраните проект снова.';
    }
}

if ($kitId > 0 && getKitById($kitId) === false) {
    $errors['kit_id'] = 'Исходный готовый комплект не найден.';
}

$draftPayload = [
    'title'       => $title,
    'notes'       => $notes,
    'save_mode'   => $saveMode === 'update' ? 'update' : 'new',
    'trip_id'     => $tripId,
    'kit_id'      => $kitId,
    'params'      => $params,
    'product_ids' => array_values(array_unique($productIds)),
    'owned_ids'   => array_values(array_intersect(array_unique($ownedIds), array_unique($productIds))),
];

if ($errors !== []) {
    saveTripDraft($draftPayload);
    setFlash('error', (string)reset($errors));
    redirectTo('planner?draft=1');
}

// Гость: сохраняем проверенный черновик в сессию и ведём на /login с возвратом на /planner?draft=1.
if (!isLoggedIn()) {
    saveTripDraft($draftPayload);
    rememberAuthReturnUrl('planner?draft=1');
    setFlash('success', 'Войдите или зарегистрируйтесь, чтобы сохранить проект.');
    redirectTo('login');
}

if (!isCustomer()) {
    abort404();
}

$userId   = currentUserId();
$ownedMap = array_flip($ownedIds);
$items    = [];
foreach ($productIds as $productId) {
    $items[] = [
        'product_id'    => $productId,
        'already_owned' => isset($ownedMap[$productId]),
    ];
}

$tripData = [
    'kit_id'     => $kitId > 0 ? $kitId : null,
    'title'      => $title,
    'notes'      => $notes,
    'trip_type'  => $params['trip_type'],
    'season'     => $params['season'],
    'experience' => $params['experience'],
    'duration'   => $params['duration'],
    'people'     => $params['people'],
    'budget'     => $params['budget'],
];

if ($saveMode === 'update') {
    $updated = updateSavedTrip($tripId, $userId, $tripData, $items);
    if (!$updated) {
        abort404();
    }

    clearTripDraft();
    setFlash('success', 'Проект обновлён.');
    redirectTo('planner?trip=' . $tripId);
}

if (countSavedTripsByUser($userId) >= SAVED_TRIPS_PER_USER_MAX) {
    saveTripDraft($draftPayload);
    setFlash('error', 'Можно сохранить не больше ' . SAVED_TRIPS_PER_USER_MAX . ' проектов. Удалите ненужный в личном кабинете.');
    redirectTo('planner?draft=1');
}

$newTripId = createSavedTrip($userId, $tripData, $items);
clearTripDraft();
setFlash('success', 'Проект сохранён в личном кабинете.');
redirectTo('planner?trip=' . $newTripId);
