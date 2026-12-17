<?php

/*
Под-роутер правил планировщика экипировки в админке.
Защита стоит в app/controllers/admin/index.php.

    /admin/planner         → list.php   (GET — матрица и форма, POST — добавление)
    /admin/planner/delete  → delete.php (POST — удаление правила по id)
*/

$subAction = $segments[2] ?? '';

if ($subAction === '') {
    require ROOT . 'app/controllers/admin/planner/list.php';
    return;
}

if ($subAction === 'delete' && !isset($segments[3])) {
    require ROOT . 'app/controllers/admin/planner/delete.php';
    return;
}

abort404();
