<?php

/*
Под-роутер управления категориями каталога.
Защита стоит в app/controllers/admin/index.php.

    /admin/categories                → list.php
    /admin/categories/create         → create.php
    /admin/categories/42/edit        → edit.php
    /admin/categories/42/delete      → delete.php
*/

$subAction = $segments[2] ?? '';

if ($subAction === '') {
    require ROOT . 'app/controllers/admin/categories/list.php';
    return;
}

if ($subAction === 'create') {
    require ROOT . 'app/controllers/admin/categories/create.php';
    return;
}

if (is_numeric($subAction)) {
    $categoryId = requireNumericId($subAction);
    $action     = $segments[3] ?? '';

    if ($action === 'edit') {
        require ROOT . 'app/controllers/admin/categories/edit.php';
        return;
    }

    if ($action === 'delete') {
        require ROOT . 'app/controllers/admin/categories/delete.php';
        return;
    }
}

abort404();
