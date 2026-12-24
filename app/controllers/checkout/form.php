<?php

require_once ROOT . 'config/shop.php';
require_once ROOT . 'app/services/cart.php';
require_once ROOT . 'app/models/orders.php';
require_once ROOT . 'app/models/users.php';
require_once ROOT . 'app/services/order-mail.php';
require_once ROOT . 'app/validators/OrderValidator.php';

$cart = getCartDetails();

if (empty($cart['items'])) {
    redirectTo('cart');
}

$customer = isCustomer() ? getUserById(currentUserId()) : false;

$errors = [];
$input  = [
    'customer_name'    => $customer !== false ? (string)$customer['name'] : '',
    'phone'            => $customer !== false ? (string)$customer['phone'] : '',
    'email'            => $customer !== false ? (string)$customer['email'] : '',
    'delivery_method'  => 'pickup',
    'delivery_address' => $customer !== false ? (string)$customer['delivery_address'] : '',
    'payment_method'   => 'on_delivery',
    'comment'          => '',
];

if (isPost()) {
    if (!verifyCsrfToken($_POST['_csrf'] ?? '')) {
        abort404();
    }

    $input = [
        'customer_name'    => trim((string)($_POST['customer_name'] ?? '')),
        'phone'            => trim((string)($_POST['phone'] ?? '')),
        'email'            => trim((string)($_POST['email'] ?? '')),
        'delivery_method'  => trim((string)($_POST['delivery_method'] ?? '')),
        'delivery_address' => trim((string)($_POST['delivery_address'] ?? '')),
        'payment_method'   => trim((string)($_POST['payment_method'] ?? '')),
        'comment'          => postText('comment'),
    ];

    $errors = validateCheckoutData($input);

    if ($errors === []) {
        $deliveryConfig = SHOP_DELIVERY_METHODS[$input['delivery_method']];
        $orderPayload   = $input;
        if (empty($deliveryConfig['needs_address'])) {
            $orderPayload['delivery_address'] = '';
        }
        if ($customer !== false) {
            $orderPayload['user_id'] = (int)$customer['id'];
        }

        $cartQuantities = [];
        foreach ($cart['items'] as $item) {
            $cartQuantities[(string)$item['cart_key']] = (int)$item['quantity'];
        }

        $order = createOrder($orderPayload, $cartQuantities);
        clearCart();

        $donePayload = json_encode([
            'number'          => $order['number'],
            'items_total'     => $order['items_total'],
            'delivery_price'  => $order['delivery_price'],
            'total'           => $order['total'],
            'delivery_method' => $order['delivery_method'],
            'payment_method'  => $order['payment_method'],
        ], JSON_UNESCAPED_UNICODE);

        setFlash('checkout_done', $donePayload !== false ? $donePayload : '');
        sendNewOrderMails((int)$order['id']);
        redirectTo('checkout/done');
    }
}

$selectedDelivery = SHOP_DELIVERY_METHODS[$input['delivery_method']] ?? SHOP_DELIVERY_METHODS['pickup'];
$deliveryPrice    = (int)$selectedDelivery['price'];
$grandTotal       = (int)$cart['items_total'] + $deliveryPrice;

renderTemplate('pages/checkout/form.tpl', [
    'cart'            => $cart,
    'input'           => $input,
    'errors'          => $errors,
    'deliveryMethods' => SHOP_DELIVERY_METHODS,
    'paymentMethods'  => SHOP_PAYMENT_METHODS,
    'deliveryPrice'   => $deliveryPrice,
    'grandTotal'      => $grandTotal,
]);
