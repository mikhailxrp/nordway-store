<?php

/*
Справочники журнала NORDWAY: рубрики статей, лимиты.
Используются моделью posts, валидатором, страницами журнала и формой админки.
Тип похода статьи берётся из PRODUCT_PURPOSES (config/catalog.php).
*/

require_once ROOT . 'config/catalog.php';

if (!defined('POST_RUBRICS')) {
    define('POST_RUBRICS', [
        'routes' => 'Маршруты',
        'tips'   => 'Советы',
        'gear'   => 'Снаряжение',
    ]);
}

// Сколько товаров можно привязать к одной статье.
if (!defined('POST_PRODUCTS_LIMIT')) {
    define('POST_PRODUCTS_LIMIT', 6);
}

// Сколько статей выводит страница /journal.
if (!defined('JOURNAL_LIST_LIMIT')) {
    define('JOURNAL_LIST_LIMIT', 24);
}
