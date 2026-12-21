<?php

/*
Удаление сохранённого проекта путешествия покупателя (POST /account/trips/{id}/delete).
$tripId уже проверен через requireNumericId() в под-роутере account/index.php.
*/

require_once ROOT . 'app/models/saved-trips.php';

if (!isPost() || !verifyCsrfToken($_POST['_csrf'] ?? '')) {
    abort404();
}

$deleted = deleteSavedTrip($tripId, currentUserId());
if (!$deleted) {
    abort404();
}

setFlash('success', 'Проект удалён.');
redirectTo('account/trips');
