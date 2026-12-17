<?php

/*
Сервис корзины покупателя. Вся работа с $_SESSION['cart'] сосредоточена здесь.
В сессии хранится только [product_id => quantity]; актуальные цены, названия
и изображения при каждом показе загружаются из таблицы products.
*/

if (!defined('CART_MAX_ITEM_QTY')) {
    define('CART_MAX_ITEM_QTY', 10);
}

function getCartRaw(): array
{
    $raw = $_SESSION['cart'] ?? [];
    if (!is_array($raw)) {
        return [];
    }

    $cart = [];
    foreach ($raw as $productId => $quantity) {
        $id  = (int)$productId;
        $qty = (int)$quantity;

        if ($id > 0 && $qty > 0) {
            $cart[$id] = min(CART_MAX_ITEM_QTY, $qty);
        }
    }

    return $cart;
}

function getCartTotalCount(): int
{
    return array_sum(getCartRaw());
}

function addCartItem(int $productId, int $quantity): int
{
    $cart       = getCartRaw();
    $currentQty = $cart[$productId] ?? 0;
    $addQty     = max(1, min(CART_MAX_ITEM_QTY, $quantity));
    $newQty     = min(CART_MAX_ITEM_QTY, $currentQty + $addQty);

    $cart[$productId] = $newQty;
    $_SESSION['cart'] = $cart;

    return $newQty;
}

function updateCartItem(int $productId, int $quantity): bool
{
    $cart = getCartRaw();
    if (!isset($cart[$productId])) {
        return false;
    }

    $cart[$productId] = max(1, min(CART_MAX_ITEM_QTY, $quantity));
    $_SESSION['cart'] = $cart;

    return true;
}

function removeCartItem(int $productId): bool
{
    $cart = getCartRaw();
    if (!isset($cart[$productId])) {
        return false;
    }

    unset($cart[$productId]);

    if ($cart === []) {
        unset($_SESSION['cart']);
    } else {
        $_SESSION['cart'] = $cart;
    }

    return true;
}

function clearCart(): void
{
    unset($_SESSION['cart']);
}

/*
Собирает актуальный состав корзины по данным из БД.
Товары, снятые с публикации или удалённые, молча убираются из сессии.
*/
function getCartDetails(): array
{
    require_once ROOT . 'app/models/products.php';
    require_once ROOT . 'app/services/images.php';

    $cart = getCartRaw();
    if ($cart === []) {
        return [
            'items'          => [],
            'items_count'    => 0,
            'items_total'    => 0,
            'total_weight_g' => 0,
            'has_weight'     => false,
        ];
    }

    $productsById = getPublishedProductsByIds(array_keys($cart));

    $items        = [];
    $cleanedCart  = [];
    $itemsCount   = 0;
    $itemsTotal   = 0;
    $totalWeightG = 0;
    $hasWeight    = false;

    foreach ($cart as $productId => $quantity) {
        if (!isset($productsById[$productId])) {
            continue;
        }

        $product   = $productsById[$productId];
        $price     = (int)$product['price'];
        $lineTotal = $price * $quantity;
        $weightG   = $product['weight_g'] !== null ? (int)$product['weight_g'] : null;

        $cleanedCart[$productId] = $quantity;
        $itemsCount             += $quantity;
        $itemsTotal             += $lineTotal;

        if ($weightG !== null && $weightG > 0) {
            $totalWeightG += $weightG * $quantity;
            $hasWeight     = true;
        }

        $items[] = [
            'product_id'    => $productId,
            'name'          => (string)$product['name'],
            'slug'          => (string)$product['slug'],
            'sku'           => (string)$product['sku'],
            'price'         => $price,
            'old_price'     => $product['old_price'] !== null ? (int)$product['old_price'] : null,
            'weight_g'      => $weightG,
            'quantity'      => $quantity,
            'line_total'    => $lineTotal,
            'line_weight_g' => $weightG !== null ? $weightG * $quantity : null,
            'cover'         => getImageVariant($product['cover_variants'], 'thumb'),
        ];
    }

    if ($cleanedCart !== $cart) {
        if ($cleanedCart === []) {
            unset($_SESSION['cart']);
        } else {
            $_SESSION['cart'] = $cleanedCart;
        }
    }

    return [
        'items'          => $items,
        'items_count'    => $itemsCount,
        'items_total'    => $itemsTotal,
        'total_weight_g' => $totalWeightG,
        'has_weight'     => $hasWeight,
    ];
}

function formatWeightGrams(int $grams): string
{
    if ($grams < 1000) {
        return number_format($grams, 0, '', ' ') . ' г';
    }

    $kg     = $grams / 1000;
    $number = number_format($kg, 2, ',', ' ');
    $number = rtrim(rtrim($number, '0'), ',');

    return $number . ' кг';
}

/*
Безопасный внутренний адрес возврата после добавления товара в корзину.
Любые внешние URL, протокольные ссылки (//evil.test) и некорректные пути
отбрасываются с возвратом на 'cart'.
*/
function resolveCartReturnPath(string $candidate = '', string $referer = ''): string
{
    $hostName = strtolower((string)parse_url(HOST, PHP_URL_HOST));
    $hostPort = parse_url(HOST, PHP_URL_PORT);

    foreach ([$candidate, $referer] as $source) {
        $source = trim($source);
        if ($source === '') {
            continue;
        }

        if (str_contains($source, "\r") || str_contains($source, "\n") || str_contains($source, '\\')) {
            continue;
        }

        if (str_starts_with($source, '//')) {
            continue;
        }

        $parsed = parse_url($source);
        if ($parsed === false) {
            continue;
        }

        if (isset($parsed['scheme']) || isset($parsed['host'])) {
            $scheme = strtolower((string)($parsed['scheme'] ?? ''));
            $host   = strtolower((string)($parsed['host'] ?? ''));
            $port   = $parsed['port'] ?? null;

            if (!in_array($scheme, ['http', 'https'], true) || $host !== $hostName || $port !== $hostPort) {
                continue;
            }
        }

        $path = (string)($parsed['path'] ?? '');
        if ($path === '' || !str_starts_with($path, '/') || str_contains($path, '..')) {
            continue;
        }

        if (!preg_match('#^/[a-z0-9/_-]*$#i', $path)) {
            continue;
        }

        $cleanPath = ltrim($path, '/');
        $rawQuery  = (string)($parsed['query'] ?? '');

        if ($rawQuery !== '' && !str_contains($rawQuery, "\r") && !str_contains($rawQuery, "\n") && !str_contains($rawQuery, '#')) {
            $queryParams = [];
            parse_str($rawQuery, $queryParams);
            $rebuiltQuery = http_build_query($queryParams, '', '&', PHP_QUERY_RFC3986);

            if ($rebuiltQuery !== '' && !str_contains($rebuiltQuery, "\r") && !str_contains($rebuiltQuery, "\n")) {
                return $cleanPath . '?' . $rebuiltQuery;
            }
        }

        return $cleanPath;
    }

    return 'cart';
}
