<?php
// Только для локального smoke-теста: отдаёт статику, остальное — в index.php.
// Запуск из корня проекта: php -S localhost:8000 -t public dev-router.php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . '/public' . $path;
if ($path !== '/' && is_file($file)) {
    return false;
}
require __DIR__ . '/public/index.php';
