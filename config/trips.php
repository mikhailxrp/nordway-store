<?php

/*
Лимиты сохранённых проектов путешествий (Phase 11).
Используются валидатором, контроллерами и шаблонами планировщика.
*/

if (!defined('SAVED_TRIP_TITLE_MAX')) {
    define('SAVED_TRIP_TITLE_MAX', 80);
}

if (!defined('SAVED_TRIP_NOTES_MAX')) {
    define('SAVED_TRIP_NOTES_MAX', 500);
}

if (!defined('SAVED_TRIP_ITEMS_MIN')) {
    define('SAVED_TRIP_ITEMS_MIN', 1);
}

if (!defined('SAVED_TRIP_ITEMS_MAX')) {
    define('SAVED_TRIP_ITEMS_MAX', 30);
}

if (!defined('SAVED_TRIPS_PER_USER_MAX')) {
    define('SAVED_TRIPS_PER_USER_MAX', 50);
}
