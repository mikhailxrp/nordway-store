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
        // Без одобренных отзывов AVG даёт NULL — в SQLite при DESC такие строки последние.
        'rating_desc' => [
            'label'    => 'По рейтингу',
            'order_by' => "(SELECT AVG(rating) FROM product_reviews
                            WHERE product_reviews.product_id = products.id AND product_reviews.status = 'approved') DESC,
                           (SELECT COUNT(*) FROM product_reviews
                            WHERE product_reviews.product_id = products.id AND product_reviews.status = 'approved') DESC,
                           products.created_at DESC, products.id DESC",
        ],
    ]);
}

if (!defined('CATALOG_PER_PAGE')) {
    define('CATALOG_PER_PAGE', 12);
}

// Блок «С этим товаром берут»: сколько карточек видно и сколько товаров можно отметить.
if (!defined('RELATED_PRODUCTS_SHOWN')) {
    define('RELATED_PRODUCTS_SHOWN', 4);
}

if (!defined('RELATED_PRODUCTS_LIMIT')) {
    define('RELATED_PRODUCTS_LIMIT', 8);
}

/*
Справочники и границы параметров планировщика экипировки (/planner).
Типы путешествий и сезоны совпадают с PRODUCT_PURPOSES и PRODUCT_SEASONS.
*/

if (!defined('PLANNER_EXPERIENCE')) {
    define('PLANNER_EXPERIENCE', [
        'beginner' => 'Новичок',
        'amateur'  => 'Любитель',
        'pro'      => 'Опытный',
    ]);
}

if (!defined('PLANNER_PEOPLE')) {
    define('PLANNER_PEOPLE', [
        '1'   => ['pill' => '1', 'label' => '1 чел.'],
        '2'   => ['pill' => '2', 'label' => '2 чел.'],
        '3-4' => ['pill' => '3–4', 'label' => '3–4 чел.'],
        '5+'  => ['pill' => '5+', 'label' => '5+ чел.'],
    ]);
}

if (!defined('PLANNER_DURATION_MIN')) {
    define('PLANNER_DURATION_MIN', 2);
}

if (!defined('PLANNER_DURATION_MAX')) {
    define('PLANNER_DURATION_MAX', 14);
}

if (!defined('PLANNER_DURATION_DEFAULT')) {
    define('PLANNER_DURATION_DEFAULT', 7);
}

if (!defined('PLANNER_BUDGET_MIN')) {
    define('PLANNER_BUDGET_MIN', 30000);
}

if (!defined('PLANNER_BUDGET_MAX')) {
    define('PLANNER_BUDGET_MAX', 150000);
}

if (!defined('PLANNER_BUDGET_STEP')) {
    define('PLANNER_BUDGET_STEP', 5000);
}

if (!defined('PLANNER_BUDGET_DEFAULT')) {
    define('PLANNER_BUDGET_DEFAULT', 80000);
}

if (!defined('PLANNER_DEFAULT_TRIP_TYPE')) {
    define('PLANNER_DEFAULT_TRIP_TYPE', 'trekking');
}

if (!defined('PLANNER_DEFAULT_SEASON')) {
    define('PLANNER_DEFAULT_SEASON', 'summer');
}

if (!defined('PLANNER_DEFAULT_EXPERIENCE')) {
    define('PLANNER_DEFAULT_EXPERIENCE', 'amateur');
}

if (!defined('PLANNER_DEFAULT_PEOPLE')) {
    define('PLANNER_DEFAULT_PEOPLE', '2');
}
