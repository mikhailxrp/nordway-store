<?php

/*
Под-роутер корзины:
    /cart          → view.php
    /cart/add      → add.php     (POST)
    /cart/add-kit  → add-kit.php (POST)
    /cart/update   → update.php  (POST)
    /cart/remove   → remove.php  (POST)
*/

$cartAction = $segments[1] ?? '';

if (isset($segments[2])) {
    abort404();
}

if ($cartAction === '') {
    require ROOT . 'app/controllers/cart/view.php';
    return;
}

if ($cartAction === 'add') {
    require ROOT . 'app/controllers/cart/add.php';
    return;
}

if ($cartAction === 'add-kit') {
    require ROOT . 'app/controllers/cart/add-kit.php';
    return;
}

if ($cartAction === 'update') {
    require ROOT . 'app/controllers/cart/update.php';
    return;
}

if ($cartAction === 'remove') {
    require ROOT . 'app/controllers/cart/remove.php';
    return;
}

abort404();
