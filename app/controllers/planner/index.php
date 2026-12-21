<?php

/*
Под-роутер раздела /planner:
    /planner      → просмотр планировщика (обычный, ?kit={slug}, ?trip={id}, ?draft=1)
    /planner/save → сохранение проекта путешествия (POST)
*/

$subAction = $segments[1] ?? '';

if ($subAction === '') {
    require ROOT . 'app/controllers/planner/view.php';
    return;
}

if ($subAction === 'save' && !isset($segments[2])) {
    require ROOT . 'app/controllers/planner/save.php';
    return;
}

abort404();
