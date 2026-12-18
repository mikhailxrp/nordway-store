<?php

/*
Настройки готовых экспертных комплектов экипировки.
Справочники маршрута (PRODUCT_PURPOSES, PRODUCT_SEASONS, PLANNER_EXPERIENCE,
PLANNER_PEOPLE и границы длительности/бюджета) берутся из config/catalog.php.
*/

require_once ROOT . 'config/catalog.php';

// Сколько товаров можно включить в один комплект.
if (!defined('KIT_PRODUCTS_LIMIT')) {
    define('KIT_PRODUCTS_LIMIT', 12);
}

// Сколько комплектов выводится на главной странице в секции #expert-kits.
if (!defined('HOME_KITS_LIMIT')) {
    define('HOME_KITS_LIMIT', 3);
}
