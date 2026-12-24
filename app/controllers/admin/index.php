<?php

/*
Под-роутер админки. Первой строкой — защита: всё, что ниже,
доступно только вошедшему админу.

    /admin                    → products/list.php (после Таска 2) / blog/list.php
    /admin/products/...       → products/index.php
    /admin/categories/...     → categories/index.php
    /admin/reviews/...        → reviews/index.php
    /admin/blog/...           → blog/index.php
    /admin/pages/...          → pages/index.php
    /admin/files/...          → files/index.php
    /admin/backups/...        → backups/index.php
    /admin/logs/...           → logs/index.php
    /admin/password           → password.php
    /admin/email              → email.php
    /admin/smtp               → smtp.php
    /admin/system             → system.php
*/

requireAdmin();

$adminSection = $segments[1] ?? '';

if ($adminSection === '') {
    $defaultController = ROOT . 'app/controllers/admin/products/list.php';

    if (is_file($defaultController)) {
        require $defaultController;
        return;
    }

    require ROOT . 'app/controllers/admin/blog/list.php';
    return;
}

if ($adminSection === 'products' && is_file(ROOT . 'app/controllers/admin/products/index.php')) {
    require ROOT . 'app/controllers/admin/products/index.php';
    return;
}

if ($adminSection === 'categories') {
    require ROOT . 'app/controllers/admin/categories/index.php';
    return;
}

if ($adminSection === 'orders') {
    require ROOT . 'app/controllers/admin/orders/index.php';
    return;
}

if ($adminSection === 'reviews') {
    require ROOT . 'app/controllers/admin/reviews/index.php';
    return;
}

if ($adminSection === 'planner') {
    require ROOT . 'app/controllers/admin/planner/index.php';
    return;
}

if ($adminSection === 'kits') {
    require ROOT . 'app/controllers/admin/kits/index.php';
    return;
}

if ($adminSection === 'blog') {
    require ROOT . 'app/controllers/admin/blog/index.php';
    return;
}

if ($adminSection === 'pages') {
    require ROOT . 'app/controllers/admin/pages/index.php';
    return;
}

if ($adminSection === 'files') {
    require ROOT . 'app/controllers/admin/files/index.php';
    return;
}

if ($adminSection === 'backups') {
    require ROOT . 'app/controllers/admin/backups/index.php';
    return;
}

if ($adminSection === 'logs') {
    require ROOT . 'app/controllers/admin/logs/index.php';
    return;
}

if ($adminSection === 'password' && !isset($segments[2])) {
    require ROOT . 'app/controllers/admin/password.php';
    return;
}

if ($adminSection === 'email' && !isset($segments[2])) {
    require ROOT . 'app/controllers/admin/email.php';
    return;
}

if ($adminSection === 'smtp' && !isset($segments[2])) {
    require ROOT . 'app/controllers/admin/smtp.php';
    return;
}

if ($adminSection === 'system' && !isset($segments[2])) {
    require ROOT . 'app/controllers/admin/system.php';
    return;
}

abort404();
