<?php

/*
Письма о заказе: покупателю — о приёме и смене статуса, магазину — о новом заказе.
Сценарий — .docs/product/logic/order-emails.md.

Данные берутся из базы, поэтому вызывать после записи заказа. Ни одна функция
не бросает исключений: письмо не должно ломать оформление и смену статуса.
*/

require_once ROOT . 'config/shop.php';
require_once ROOT . 'app/models/orders.php';
require_once ROOT . 'app/services/mail-settings.php';
require_once ROOT . 'app/services/mail.php';

// Статусы, о которых пишем покупателю, и слово для темы и текста. «Новый» — без письма.
const ORDER_MAIL_STATUSES = [
    'processing' => 'в обработке',
    'shipped'    => 'отправлен',
    'completed'  => 'выполнен',
    'cancelled'  => 'отменён',
];

/*
Письма о новом заказе. Сбой одного не мешает другому.
*/
function sendNewOrderMails(int $orderId): void
{
    try {
        $order = getOrderById($orderId);

        if ($order === false) {
            return;
        }

        $items     = getOrderItems($orderId);
        $shopEmail = (string)mailSettings()['orders_email'];
    } catch (Throwable $e) {
        logOrderMailFailure($e);
        return;
    }

    sendOrderMail(
        (string)$order['email'],
        'Заказ ' . $order['number'] . ' принят — ' . APP_NAME,
        buildOrderCreatedMailBody($order, $items)
    );

    if ($shopEmail !== '') {
        sendOrderMail(
            $shopEmail,
            'Новый заказ ' . $order['number'] . ' — ' . formatPrice((int)$order['total']),
            buildShopOrderMailBody($order, $items)
        );
    }
}

/*
Письмо покупателю о новом статусе. false — письмо должно было уйти, но не ушло;
для статуса без письма — true.
*/
function sendOrderStatusMail(int $orderId): bool
{
    try {
        $order = getOrderById($orderId);
    } catch (Throwable $e) {
        logOrderMailFailure($e);
        return false;
    }

    if ($order === false || !isset(ORDER_MAIL_STATUSES[$order['status']])) {
        return true;
    }

    return sendOrderMail(
        (string)$order['email'],
        'Заказ ' . $order['number'] . ' ' . ORDER_MAIL_STATUSES[$order['status']] . ' — ' . APP_NAME,
        buildOrderStatusMailBody($order)
    );
}

function sendOrderMail(string $to, string $subject, string $body): bool
{
    try {
        return sendMail($to, $subject, $body);
    } catch (Throwable $e) {
        logOrderMailFailure($e);
        return false;
    }
}

function logOrderMailFailure(Throwable $e): void
{
    app_write_error_log('Mail', 'Письмо о заказе: ' . $e->getMessage(), $e->getFile(), $e->getLine());
}

function buildOrderCreatedMailBody(array $order, array $items): string
{
    return implode("\n", array_merge(
        [
            'Здравствуйте, ' . $order['customer_name'] . '!',
            '',
            'Мы приняли ваш заказ ' . $order['number'] . '. Напишем, когда его статус изменится.',
            '',
        ],
        buildOrderDetailsLines($order, $items),
        buildOrderAccountLines($order),
        buildOrderMailFooter()
    ));
}

function buildOrderStatusMailBody(array $order): string
{
    return implode("\n", array_merge(
        [
            'Здравствуйте, ' . $order['customer_name'] . '!',
            '',
            'Статус заказа ' . $order['number'] . ': ' . ORDER_MAIL_STATUSES[$order['status']] . '.',
            'Сумма заказа: ' . formatPrice((int)$order['total']),
        ],
        buildOrderAccountLines($order),
        buildOrderMailFooter()
    ));
}

function buildShopOrderMailBody(array $order, array $items): string
{
    $lines = [
        'Новый заказ ' . $order['number'] . '.',
        '',
        'Покупатель: ' . $order['customer_name'],
        'Телефон: ' . $order['phone'],
        'Email: ' . $order['email'],
    ];

    if ((string)$order['comment'] !== '') {
        $lines[] = 'Комментарий: ' . $order['comment'];
    }

    return implode("\n", array_merge(
        $lines,
        [''],
        buildOrderDetailsLines($order, $items),
        ['', 'Открыть заказ в админке:', siteUrl() . 'admin/orders/' . (int)$order['id']]
    ));
}

/*
Состав, суммы, доставка и оплата — общая часть писем о новом заказе.
*/
function buildOrderDetailsLines(array $order, array $items): array
{
    $lines = ['Состав заказа:'];

    foreach ($items as $item) {
        $name     = $item['name'] . ((string)$item['variant_label'] !== '' ? ' (' . $item['variant_label'] . ')' : '');
        $price    = (int)$item['price'];
        $quantity = (int)$item['quantity'];

        $lines[] = '- ' . $name . ': ' . $quantity . ' × ' . formatPrice($price)
            . ' = ' . formatPrice($price * $quantity);
    }

    $deliveryPrice  = (int)$order['delivery_price'];
    $deliveryMethod = SHOP_DELIVERY_METHODS[$order['delivery_method']]['label'] ?? $order['delivery_method'];
    $paymentMethod  = SHOP_PAYMENT_METHODS[$order['payment_method']]['label'] ?? $order['payment_method'];

    $lines[] = '';
    $lines[] = 'Товары: ' . formatPrice((int)$order['items_total']);
    $lines[] = 'Доставка: ' . ($deliveryPrice === 0 ? 'бесплатно' : formatPrice($deliveryPrice));
    $lines[] = 'Итого: ' . formatPrice((int)$order['total']);
    $lines[] = '';
    $lines[] = 'Способ доставки: ' . $deliveryMethod;

    if ((string)$order['delivery_address'] !== '') {
        $lines[] = 'Адрес: ' . $order['delivery_address'];
    }

    $lines[] = 'Оплата: ' . $paymentMethod;

    return $lines;
}

/*
Ссылка на заказ в кабинете. У гостевого заказа страницы в кабинете нет.
*/
function buildOrderAccountLines(array $order): array
{
    if ($order['user_id'] === null) {
        return [];
    }

    return ['', 'Заказ в личном кабинете:', siteUrl() . 'account/orders/' . $order['number']];
}

function buildOrderMailFooter(): array
{
    return ['', APP_NAME, siteUrl()];
}
