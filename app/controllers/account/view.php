<?php

/*
Главная страница личного кабинета покупателя: сводка профиля и список заказов.
*/

require_once ROOT . 'config/shop.php';
require_once ROOT . 'app/models/users.php';
require_once ROOT . 'app/models/orders.php';
require_once ROOT . 'app/services/account.php';

$user = getUserById(currentUserId());
requireFound($user);

$orders = getOrdersByUserId((int)$user['id']);

renderTemplate('pages/account/view.tpl', [
    'user'     => $user,
    'account'  => buildAccountSummary($user, 'orders'),
    'orders'   => $orders,
    'statuses' => SHOP_ORDER_STATUSES,
]);
