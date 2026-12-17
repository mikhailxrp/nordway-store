<?php

/*
Справочники каталога: сезонность, назначение, сортировки и размер страницы.
Используются моделью товаров, валидатором, хелпером каталога и формами админки.
*/

if (!defined('PRODUCT_SEASONS')) {
    define('PRODUCT_SEASONS', [
        'spring' => 'Весна',
        'summer' => 'Лето',
        'autumn' => 'Осень',
        'winter' => 'Зима',
    ]);
}

if (!defined('PRODUCT_PURPOSES')) {
    define('PRODUCT_PURPOSES', [
        'trekking' => 'Треккинг',
        'camping'  => 'Кемпинг',
        'mountain' => 'Горный поход',
        'roadtrip' => 'Автопутешествие',
    ]);
}

if (!defined('CATALOG_SORTS')) {
    define('CATALOG_SORTS', [
        'new' => [
            'label'    => 'Сначала новинки',
            'order_by' => 'products.created_at DESC, products.id DESC',
        ],
        'price_asc' => [
            'label'    => 'Сначала дешевле',
            'order_by' => 'products.price ASC, products.id DESC',
        ],
        'price_desc' => [
            'label'    => 'Сначала дороже',
            'order_by' => 'products.price DESC, products.id DESC',
        ],
        'weight_asc' => [
            'label'    => 'По весу (легче)',
            'order_by' => 'CASE WHEN products.weight_g IS NULL THEN 1 ELSE 0 END ASC, products.weight_g ASC, products.id DESC',
        ],
    ]);
}

if (!defined('CATALOG_PER_PAGE')) {
    define('CATALOG_PER_PAGE', 12);
}
