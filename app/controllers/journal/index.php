<?php

/*
Под-роутер журнала NORDWAY.
    /journal               → list.php (все статьи или ?rubric=routes|tips|gear)
    /journal/{slug}        → view.php (опубликованная статья, иначе 404)
Управление статьями — в админке: app/controllers/admin/blog/.
*/

if (isset($segments[2])) {
    abort404();
}

$postSlug = (string)($segments[1] ?? '');

if ($postSlug === '') {
    require ROOT . 'app/controllers/journal/list.php';
    return;
}

require ROOT . 'app/controllers/journal/view.php';
