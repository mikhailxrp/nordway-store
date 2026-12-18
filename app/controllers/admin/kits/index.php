<?php

/*
Под-роутер управления готовыми комплектами.
Защита стоит в app/controllers/admin/index.php.

    /admin/kits                → list.php
    /admin/kits/create         → create.php
    /admin/kits/42/edit        → edit.php
    /admin/kits/42/delete      → delete.php
*/

$subAction = $segments[2] ?? '';

if ($subAction === '') {
    require ROOT . 'app/controllers/admin/kits/list.php';
    return;
}

if ($subAction === 'create') {
    require ROOT . 'app/controllers/admin/kits/create.php';
    return;
}

if (is_numeric($subAction)) {
    $kitId  = requireNumericId($subAction);
    $action = $segments[3] ?? '';

    if ($action === 'edit') {
        require ROOT . 'app/controllers/admin/kits/edit.php';
        return;
    }

    if ($action === 'delete') {
        require ROOT . 'app/controllers/admin/kits/delete.php';
        return;
    }
}

abort404();
