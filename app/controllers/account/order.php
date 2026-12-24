<?php

/*
Детальная страница заказа покупателя: /account/orders/{number}.
Заказ ищется строго по паре user_id + number; чужой или несуществующий — 404.
*/

require_once ROOT . 'config/shop.php';
require_once ROOT . 'app/models/users.php';
require_once ROOT . 'app/models/orders.php';
require_once ROOT . 'app/services/images.php';
require_once ROOT . 'app/services/account.php';
require_once ROOT . 'app/services/reviews.php';

$user = getUserById(currentUserId());
requireFound($user);

$order = getUserOrderByNumber((int)$user['id'], $orderNumber);
requireFound($order);

$rawItems = getOrderItems((int)$order['id']);
$items    = [];

// Отзыв доступен только у товаров выполненного заказа.
$isCompleted    = $order['status'] === 'completed';
$reviewStatuses = $isCompleted ? getUserReviewStatuses((int)$user['id']) : [];

foreach ($rawItems as $item) {
    $itemProductId = $item['product_id'] !== null ? (int)$item['product_id'] : 0;
    $reviewStatus  = $reviewStatuses[$itemProductId] ?? null;

    $items[] = [
        'product_id'           => $item['product_id'] !== null ? (int)$item['product_id'] : null,
        'product_slug'         => (string)($item['product_slug'] ?? ''),
        'product_is_published' => !empty($item['product_is_published']),
        'variant_label'        => (string)($item['variant_label'] ?? ''),
        'name'                 => (string)$item['name'],
        'sku'                  => (string)$item['sku'],
        'price'                => (int)$item['price'],
        'quantity'             => (int)$item['quantity'],
        'line_total'           => (int)$item['price'] * (int)$item['quantity'],
        'cover'                => getImageVariant($item['cover_variants'] ?? null, 'thumb'),
        'can_review'           => $isCompleted && $itemProductId > 0
            && ($reviewStatus !== null || !empty($item['product_is_published'])),
        'review_status'        => $reviewStatus !== null ? REVIEW_STATUSES[$reviewStatus] : null,
    ];
}

$deliveryKey   = (string)$order['delivery_method'];
$paymentKey    = (string)$order['payment_method'];
$statusKey     = (string)$order['status'];
$deliveryLabel = (string)(SHOP_DELIVERY_METHODS[$deliveryKey]['label'] ?? $deliveryKey);
$paymentLabel  = (string)(SHOP_PAYMENT_METHODS[$paymentKey]['label'] ?? $paymentKey);
$statusInfo    = SHOP_ORDER_STATUSES[$statusKey] ?? ['label' => $statusKey, 'badge' => 'badge--info'];

renderTemplate('pages/account/order.tpl', [
    'account'       => buildAccountSummary($user, 'orders'),
    'order'         => $order,
    'items'         => $items,
    'statusInfo'    => $statusInfo,
    'deliveryLabel' => $deliveryLabel,
    'paymentLabel'  => $paymentLabel,
]);
