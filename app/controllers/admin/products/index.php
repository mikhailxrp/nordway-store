<?php

/*
Под-роутер управления товарами каталога.
Защита стоит в app/controllers/admin/index.php.

    /admin/products                              → list.php
    /admin/products/create                       → create.php
    /admin/products/42/edit                      → edit.php
    /admin/products/42/delete                    → delete.php
    /admin/products/42/images/7/delete           → image-delete.php
*/

$subAction = $segments[2] ?? '';

if ($subAction === '') {
    require ROOT . 'app/controllers/admin/products/list.php';
    return;
}

if ($subAction === 'create') {
    require ROOT . 'app/controllers/admin/products/create.php';
    return;
}

if (is_numeric($subAction)) {
    $productId = requireNumericId($subAction);
    $action    = $segments[3] ?? '';

    if ($action === 'edit') {
        require ROOT . 'app/controllers/admin/products/edit.php';
        return;
    }

    if ($action === 'delete') {
        require ROOT . 'app/controllers/admin/products/delete.php';
        return;
    }

    if ($action === 'images' && isset($segments[4]) && ($segments[5] ?? '') === 'delete') {
        $imageId = requireNumericId($segments[4]);
        require ROOT . 'app/controllers/admin/products/image-delete.php';
        return;
    }
}

abort404();
