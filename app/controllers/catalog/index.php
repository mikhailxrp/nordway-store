<?php

/*
Под-роутер публичного каталога:
    /catalog         → list.php (все опубликованные товары)
    /catalog/{slug}  → list.php (товары одной категории; неизвестный slug — 404)
*/

if (isset($segments[2])) {
    abort404();
}

$categorySlug = (string)($segments[1] ?? '');

require ROOT . 'app/controllers/catalog/list.php';
