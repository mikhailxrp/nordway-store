<?php

/*
Под-роутер отзывов в админке:
    /admin/reviews              → list.php
    /admin/reviews/{id}/status  → status.php (POST)
    /admin/reviews/{id}/delete  → delete.php (POST)
*/

$reviewSegment = $segments[2] ?? '';

if ($reviewSegment === '') {
    require ROOT . 'app/controllers/admin/reviews/list.php';
    return;
}

$reviewId = requireNumericId($reviewSegment);
$action   = $segments[3] ?? '';

if (isset($segments[4])) {
    abort404();
}

if ($action === 'status') {
    require ROOT . 'app/controllers/admin/reviews/status.php';
    return;
}

if ($action === 'delete') {
    require ROOT . 'app/controllers/admin/reviews/delete.php';
    return;
}

abort404();
