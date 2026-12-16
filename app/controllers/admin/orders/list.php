<?php

require_once ROOT . 'config/shop.php';
require_once ROOT . 'app/models/orders.php';

$orders = getAllOrders();

renderTemplate('admin/pages/orders/list.tpl', [
    'orders'   => $orders,
    'statuses' => SHOP_ORDER_STATUSES,
    'success'  => getFlash('success'),
    'error'    => getFlash('error'),
]);
