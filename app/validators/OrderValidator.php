<?php

/*
Валидатор оформления заказа и смены статуса в админке.
Всегда возвращает массив ошибок (пустой — если ошибок нет).
*/

require_once ROOT . 'config/shop.php';

function validateCheckoutData(array $data): array
{
    $errors = [];

    $name = trim((string)($data['customer_name'] ?? ''));
    if ($name === '') {
        $errors['customer_name'] = 'Укажите ваше имя';
    } elseif (mb_strlen($name) > 100) {
        $errors['customer_name'] = 'Имя не должно быть длиннее 100 символов';
    }

    $phone        = trim((string)($data['phone'] ?? ''));
    $phoneCleaned = (string)preg_replace('/[\s()\-+]+/', '', $phone);
    if ($phone === '') {
        $errors['phone'] = 'Укажите номер телефона';
    } elseif (!preg_match('/^\d{10,15}$/', $phoneCleaned)) {
        $errors['phone'] = 'Введите корректный номер телефона (от 10 до 15 цифр)';
    }

    $email = trim((string)($data['email'] ?? ''));
    if ($email === '') {
        $errors['email'] = 'Укажите адрес электронной почты';
    } elseif (mb_strlen($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Введите корректный email';
    }

    $deliveryMethod = trim((string)($data['delivery_method'] ?? ''));
    $deliveryConfig = SHOP_DELIVERY_METHODS[$deliveryMethod] ?? null;
    if ($deliveryConfig === null) {
        $errors['delivery_method'] = 'Выберите способ доставки';
    }

    $deliveryAddress = trim((string)($data['delivery_address'] ?? ''));
    if ($deliveryConfig !== null && !empty($deliveryConfig['needs_address']) && $deliveryAddress === '') {
        $errors['delivery_address'] = 'Укажите адрес для курьерской доставки';
    } elseif (mb_strlen($deliveryAddress) > 300) {
        $errors['delivery_address'] = 'Адрес не должен быть длиннее 300 символов';
    }

    $paymentMethod = trim((string)($data['payment_method'] ?? ''));
    $paymentConfig = SHOP_PAYMENT_METHODS[$paymentMethod] ?? null;
    if ($paymentConfig === null || empty($paymentConfig['enabled'])) {
        $errors['payment_method'] = 'Выберите доступный способ оплаты';
    }

    $comment = (string)($data['comment'] ?? '');
    if (mb_strlen($comment) > 1000) {
        $errors['comment'] = 'Комментарий не должен быть длиннее 1000 символов';
    }

    return $errors;
}

function validateOrderStatus(string $status): array
{
    $errors = [];

    if (!isset(SHOP_ORDER_STATUSES[$status])) {
        $errors['status'] = 'Выберите корректный статус заказа';
    }

    return $errors;
}
