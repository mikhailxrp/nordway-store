<?php

/*
Настройки магазина: способы доставки, способы оплаты и статусы заказа.
Используется валидатором, моделью заказов, оформлением заказа и админкой.
*/

if (!defined('SHOP_DELIVERY_METHODS')) {
    define('SHOP_DELIVERY_METHODS', [
        'pickup' => [
            'label'         => 'Самовывоз из магазина',
            'description'   => 'Получение в пункте выдачи NORDWAY в день сборки',
            'price'         => 0,
            'needs_address' => false,
        ],
        'courier' => [
            'label'         => 'Курьер по городу',
            'description'   => 'Доставка курьером до двери по указанному адресу',
            'price'         => 490,
            'needs_address' => true,
        ],
    ]);
}

if (!defined('SHOP_PAYMENT_METHODS')) {
    define('SHOP_PAYMENT_METHODS', [
        'on_delivery' => [
            'label'       => 'Картой или наличными при получении',
            'description' => 'Оплата курьеру или на кассе при самовывозе',
            'enabled'     => true,
            'badge'       => '',
        ],
        'online' => [
            'label'       => 'Онлайн-оплата',
            'description' => 'Оплата банковской картой на сайте',
            'enabled'     => false,
            'badge'       => 'скоро',
        ],
    ]);
}

if (!defined('SHOP_ORDER_STATUSES')) {
    define('SHOP_ORDER_STATUSES', [
        'new' => [
            'label' => 'Новый',
            'badge' => 'badge--info',
        ],
        'processing' => [
            'label' => 'В обработке',
            'badge' => 'badge--warning',
        ],
        'shipped' => [
            'label' => 'Отправлен',
            'badge' => 'badge--hit',
        ],
        'completed' => [
            'label' => 'Выполнен',
            'badge' => 'badge--success',
        ],
        'cancelled' => [
            'label' => 'Отменён',
            'badge' => 'badge--error',
        ],
    ]);
}
