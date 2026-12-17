<?php

/*
Под-роутер публичного раздела /blog.
Публично доступны список опубликованных записей и просмотр одной записи.
Управление записями — в админке: app/controllers/admin/blog/.

    /blog                  → list.php
    /blog/my-slug          → view.php
*/

$postSlug = $segments[1] ?? '';

if (isset($segments[2])) {
    abort404();
}

if ($postSlug === '') {
    require ROOT . 'app/controllers/blog/list.php';
    return;
}

require ROOT . 'app/controllers/blog/view.php';
