<?php

/*
Под-роутер сравнения товаров:
    /compare        → view.php
    /compare/add    → add.php    (POST)
    /compare/remove → remove.php (POST)
    /compare/clear  → clear.php  (POST)
*/

$compareAction = $segments[1] ?? '';

if (isset($segments[2])) {
    abort404();
}

if ($compareAction === '') {
    require ROOT . 'app/controllers/compare/view.php';
    return;
}

if ($compareAction === 'add') {
    require ROOT . 'app/controllers/compare/add.php';
    return;
}

if ($compareAction === 'remove') {
    require ROOT . 'app/controllers/compare/remove.php';
    return;
}

if ($compareAction === 'clear') {
    require ROOT . 'app/controllers/compare/clear.php';
    return;
}

abort404();
