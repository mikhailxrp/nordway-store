<?php

// $orderId задан в app/controllers/admin/orders/index.php через requireNumericId().

require_once ROOT . 'config/shop.php';
require_once ROOT . 'app/models/orders.php';

$order = getOrderById($orderId);
requireFound($order);

$items = getOrderItems($orderId);

$deliveryKey   = (string)$order['delivery_method'];
$paymentKey    = (string)$order['payment_method'];
$statusKey     = (string)$order['status'];
$deliveryLabel = (string)(SHOP_DELIVERY_METHODS[$deliveryKey]['label'] ?? $deliveryKey);
$paymentLabel  = (string)(SHOP_PAYMENT_METHODS[$paymentKey]['label'] ?? $paymentKey);
$statusInfo    = SHOP_ORDER_STATUSES[$statusKey] ?? ['label' => $statusKey, 'badge' => 'badge--md'];

renderTemplate('admin/pages/orders/view.tpl', [
    'order'         => $order,
    'items'         => $items,
    'statuses'      => SHOP_ORDER_STATUSES,
    'statusInfo'    => $statusInfo,
    'deliveryLabel' => $deliveryLabel,
    'paymentLabel'  => $paymentLabel,
    'success'       => getFlash('success'),
    'error'         => getFlash('error'),
]);
