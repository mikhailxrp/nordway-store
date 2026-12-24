<?php

/*
Под-роутер избранного:
    /favorites        → view.php
    /favorites/add    → add.php    (POST)
    /favorites/remove → remove.php (POST)
*/

$favoritesAction = $segments[1] ?? '';

if (isset($segments[2])) {
    abort404();
}

if ($favoritesAction === '') {
    require ROOT . 'app/controllers/favorites/view.php';
    return;
}

if ($favoritesAction === 'add') {
    require ROOT . 'app/controllers/favorites/add.php';
    return;
}

if ($favoritesAction === 'remove') {
    require ROOT . 'app/controllers/favorites/remove.php';
    return;
}

abort404();
