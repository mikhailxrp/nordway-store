<?php

/*
Раздел «Мои проекты» в личном кабинете покупателя (/account/trips).
*/

require_once ROOT . 'app/models/users.php';
require_once ROOT . 'app/services/account.php';
require_once ROOT . 'app/services/saved-trips.php';

$user = getUserById(currentUserId());
requireFound($user);

$userId = (int)$user['id'];
$trips  = getSavedTripCardsForUser($userId);

renderTemplate('pages/account/trips.tpl', [
    'account' => buildAccountSummary($user, 'trips'),
    'trips'   => $trips,
]);
