<?php

// $orderId задан в app/controllers/admin/orders/index.php через requireNumericId().

require_once ROOT . 'config/shop.php';
require_once ROOT . 'app/models/orders.php';
require_once ROOT . 'app/services/order-mail.php';
require_once ROOT . 'app/validators/OrderValidator.php';

if (!isPost() || !verifyCsrfToken($_POST['_csrf'] ?? '')) {
    abort404();
}

$order = getOrderById($orderId);
requireFound($order);

$status = trim((string)($_POST['status'] ?? ''));
$errors = validateOrderStatus($status);

if ($errors !== []) {
    setFlash('error', $errors['status']);
    redirectTo('admin/orders/' . $orderId);
}

$statusLabel = (string)SHOP_ORDER_STATUSES[$status]['label'];

if (!updateOrderStatus($orderId, $status)) {
    setFlash('success', 'Статус заказа уже «' . $statusLabel . '»');
    redirectTo('admin/orders/' . $orderId);
}

setFlash('success', 'Статус заказа обновлён: «' . $statusLabel . '»');

if (!sendOrderStatusMail($orderId)) {
    setFlash('error', 'Письмо покупателю не ушло. Причина — в журнале ошибок.');
}

redirectTo('admin/orders/' . $orderId);
