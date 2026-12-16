<?php

/*
Под-роутер оформления заказа:
    /checkout       → form.php (GET / POST)
    /checkout/done  → done.php (GET)
*/

$checkoutAction = $segments[1] ?? '';

if (isset($segments[2])) {
    abort404();
}

if ($checkoutAction === '') {
    require ROOT . 'app/controllers/checkout/form.php';
    return;
}

if ($checkoutAction === 'done') {
    require ROOT . 'app/controllers/checkout/done.php';
    return;
}

abort404();
