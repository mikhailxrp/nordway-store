<?php

/*
Старый адрес раздела. Блог стал журналом NORDWAY (Phase 9):
    /blog          → 301 /journal
    /blog/{slug}   → 301 /journal/{slug}
Существование статьи проверяет уже /journal/{slug}.
*/

if (isset($segments[2])) {
    abort404();
}

$postSlug = (string)($segments[1] ?? '');

if ($postSlug === '') {
    redirectTo('journal', 301);
}

if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $postSlug)) {
    abort404();
}

redirectTo('journal/' . $postSlug, 301);
