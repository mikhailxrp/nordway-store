<?php

require_once ROOT . 'config/shop.php';

$raw = getFlash('checkout_done');
if ($raw === null || $raw === '') {
    redirectTo('catalog');
}

$order = json_decode($raw, true);
if (!is_array($order) || empty($order['number'])) {
    redirectTo('catalog');
}

$deliveryKey   = (string)($order['delivery_method'] ?? '');
$paymentKey    = (string)($order['payment_method'] ?? '');
$deliveryLabel = (string)(SHOP_DELIVERY_METHODS[$deliveryKey]['label'] ?? $deliveryKey);
$paymentLabel  = (string)(SHOP_PAYMENT_METHODS[$paymentKey]['label'] ?? $paymentKey);

renderTemplate('pages/checkout/done.tpl', [
    'order'         => $order,
    'deliveryLabel' => $deliveryLabel,
    'paymentLabel'  => $paymentLabel,
]);
