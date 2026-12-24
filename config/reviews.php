<?php

/*
Отзывы о товарах: границы полей, подписи оценок и статусы модерации.
Используются валидатором, контроллерами и шаблонами кабинета, витрины и админки.
*/

if (!defined('REVIEW_RATINGS')) {
    define('REVIEW_RATINGS', [
        1 => 'Плохо',
        2 => 'Так себе',
        3 => 'Нормально',
        4 => 'Хорошо',
        5 => 'Отлично',
    ]);
}

if (!defined('REVIEW_AUTHOR_MAX')) {
    define('REVIEW_AUTHOR_MAX', 60);
}

if (!defined('REVIEW_BODY_MIN')) {
    define('REVIEW_BODY_MIN', 10);
}

if (!defined('REVIEW_BODY_MAX')) {
    define('REVIEW_BODY_MAX', 2000);
}

// Сколько отзывов видно на странице товара до «Показать все отзывы».
if (!defined('REVIEWS_ON_PRODUCT_PAGE')) {
    define('REVIEWS_ON_PRODUCT_PAGE', 10);
}

// label — для покупателя и админки, filter — название вкладки в /admin/reviews.
if (!defined('REVIEW_STATUSES')) {
    define('REVIEW_STATUSES', [
        'pending' => [
            'label'  => 'На проверке',
            'filter' => 'На проверке',
            'badge'  => 'badge--warning',
        ],
        'approved' => [
            'label'  => 'Опубликован',
            'filter' => 'Опубликованы',
            'badge'  => 'badge--success',
        ],
        'rejected' => [
            'label'  => 'Не опубликован',
            'filter' => 'Отклонены',
            'badge'  => 'badge--error',
        ],
    ]);
}
