<?php

/*
Под-роутер заказов в админке:
    /admin/orders              → list.php
    /admin/orders/{id}         → view.php
    /admin/orders/{id}/status  → status.php (POST)
*/

$orderSegment = $segments[2] ?? '';

if ($orderSegment === '') {
    require ROOT . 'app/controllers/admin/orders/list.php';
    return;
}

if (is_numeric($orderSegment)) {
    $orderId = requireNumericId($orderSegment);
    $action  = $segments[3] ?? '';

    if (isset($segments[4])) {
        abort404();
    }

    if ($action === '') {
        require ROOT . 'app/controllers/admin/orders/view.php';
        return;
    }

    if ($action === 'status') {
        require ROOT . 'app/controllers/admin/orders/status.php';
        return;
    }

    abort404();
}

abort404();
