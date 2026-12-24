<?php

/*
Карта маршрутов: начало URL → файл контроллера (или под-роутера).

Как это работает:
1. parseRoute() разбирает URL в массив сегментов.
2. Здесь из первых сегментов собирается $routeKey.
3. $routes[$routeKey] указывает на файл, который подключается.
4. Файл получает готовый $segments и разбирается с остальными сегментами сам.

Правило: в этом файле нет бизнес-логики — только сопоставление URL и файла.
*/

$segments = parseRoute();
$module   = $segments[0] ?? '/';
$routeKey = $module;

// Разделы второго уровня объявляются здесь. Пример:
// if ($module === 'admin' && isset($segments[1])) {
//     $routeKey = 'admin/' . $segments[1];
// }

$routes = [
    '/'               => ROOT . 'app/controllers/home.php',
    'catalog'         => ROOT . 'app/controllers/catalog/index.php',
    'product'         => ROOT . 'app/controllers/product/view.php',
    'planner'         => ROOT . 'app/controllers/planner/index.php',
    'compare'         => ROOT . 'app/controllers/compare/index.php',
    'favorites'       => ROOT . 'app/controllers/favorites/index.php',
    'cart'            => ROOT . 'app/controllers/cart/index.php',
    'checkout'        => ROOT . 'app/controllers/checkout/index.php',
    'journal'         => ROOT . 'app/controllers/journal/index.php',
    'blog'            => ROOT . 'app/controllers/blog/index.php', // 301 на /journal
    'pages'           => ROOT . 'app/controllers/pages/index.php',

    // Вход, регистрация и восстановление доступа.
    'login'           => ROOT . 'app/controllers/auth/login.php',
    'register'        => ROOT . 'app/controllers/auth/register.php',
    'logout'          => ROOT . 'app/controllers/auth/logout.php',
    'forgot-password' => ROOT . 'app/controllers/auth/forgot-password.php',
    'reset-password'  => ROOT . 'app/controllers/auth/reset-password.php',

    // Личный кабинет покупателя. Защита — первой строкой его под-роутера.
    'account'         => ROOT . 'app/controllers/account/index.php',

    // Админка. Защита — первой строкой её под-роутера.
    'admin'           => ROOT . 'app/controllers/admin/index.php',
];

$controller = $routes[$routeKey] ?? null;

if ($controller === null || !file_exists($controller)) {
    abort404();
}

require $controller;
