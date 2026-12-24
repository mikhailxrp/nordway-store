<?php

/*
Под-роутер личного кабинета покупателя (/account/*).
Первой строкой — requireCustomer(): гость уходит на /login с возвратом,
админ перенаправляется в /admin.
*/

requireCustomer();

$accountSection = $segments[1] ?? '';

if ($accountSection === '') {
    require ROOT . 'app/controllers/account/view.php';
    return;
}

if ($accountSection === 'orders' && isset($segments[2]) && $segments[2] !== '' && !isset($segments[3])) {
    $orderNumber = (string)$segments[2];
    require ROOT . 'app/controllers/account/order.php';
    return;
}

if ($accountSection === 'trips' && !isset($segments[2])) {
    require ROOT . 'app/controllers/account/trips.php';
    return;
}

if ($accountSection === 'trips' && isset($segments[2], $segments[3]) && $segments[3] === 'delete' && !isset($segments[4])) {
    $tripId = requireNumericId($segments[2]);
    require ROOT . 'app/controllers/account/trip-delete.php';
    return;
}

if ($accountSection === 'reviews' && isset($segments[2]) && !isset($segments[4])) {
    $productId    = requireNumericId($segments[2]);
    $reviewAction = $segments[3] ?? '';

    if ($reviewAction === '') {
        require ROOT . 'app/controllers/account/review.php';
        return;
    }

    if ($reviewAction === 'delete') {
        require ROOT . 'app/controllers/account/review-delete.php';
        return;
    }
}

if ($accountSection === 'profile' && !isset($segments[2])) {
    require ROOT . 'app/controllers/account/profile.php';
    return;
}

if ($accountSection === 'password' && !isset($segments[2])) {
    require ROOT . 'app/controllers/account/password.php';
    return;
}

abort404();
