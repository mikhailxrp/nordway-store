<?php

/*
Сервис корзины покупателя. Вся работа с $_SESSION['cart'] сосредоточена здесь.
В сессии хранится только ["productId:variantId" => quantity] (variantId = 0 для
товаров без вариантов); актуальные цены, названия, артикулы, подписи вариантов,
вес и изображения при каждом показе загружаются из БД.
*/

if (!defined('CART_MAX_ITEM_QTY')) {
    define('CART_MAX_ITEM_QTY', 10);
}

function makeCartKey(int $productId, int $variantId = 0): string
{
    return $productId . ':' . max(0, $variantId);
}

function parseCartKey(int|string $key): ?array
{
    $raw = trim((string)$key);

    if (preg_match('/^(\d+):(\d+)$/', $raw, $matches)) {
        $productId = (int)$matches[1];
        $variantId = (int)$matches[2];
        if ($productId > 0) {
            return ['product_id' => $productId, 'variant_id' => $variantId];
        }

        return null;
    }

    if (preg_match('/^\d+$/', $raw)) {
        $productId = (int)$raw;
        if ($productId > 0) {
            return ['product_id' => $productId, 'variant_id' => 0];
        }
    }

    return null;
}

function getCartRaw(): array
{
    $raw = $_SESSION['cart'] ?? [];
    if (!is_array($raw)) {
        return [];
    }

    $cart = [];
    foreach ($raw as $key => $quantity) {
        $parsed = parseCartKey($key);
        $qty    = (int)$quantity;

        if ($parsed === null || $qty <= 0) {
            continue;
        }

        $normalizedKey        = makeCartKey($parsed['product_id'], $parsed['variant_id']);
        $cart[$normalizedKey] = min(CART_MAX_ITEM_QTY, ($cart[$normalizedKey] ?? 0) + $qty);
    }

    return $cart;
}

function getCartTotalCount(): int
{
    return array_sum(getCartRaw());
}

function addCartItem(int $productId, int $quantity, int $variantId = 0): int
{
    $cart       = getCartRaw();
    $key        = makeCartKey($productId, $variantId);
    $currentQty = $cart[$key] ?? 0;
    $addQty     = max(1, min(CART_MAX_ITEM_QTY, $quantity));
    $newQty     = min(CART_MAX_ITEM_QTY, $currentQty + $addQty);

    $cart[$key]       = $newQty;
    $_SESSION['cart'] = $cart;

    return $newQty;
}

function updateCartItem(int $productId, int $quantity, int $variantId = 0): bool
{
    $cart = getCartRaw();
    $key  = makeCartKey($productId, $variantId);

    if (!isset($cart[$key])) {
        return false;
    }

    $cart[$key]       = max(1, min(CART_MAX_ITEM_QTY, $quantity));
    $_SESSION['cart'] = $cart;

    return true;
}

function removeCartItem(int $productId, int $variantId = 0): bool
{
    $cart = getCartRaw();
    $key  = makeCartKey($productId, $variantId);

    if (!isset($cart[$key])) {
        return false;
    }

    unset($cart[$key]);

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
Снятые с публикации или удалённые товары, а также отключённые/удалённые варианты
молча убираются из сессии.
*/
function getCartDetails(): array
{
    require_once ROOT . 'app/models/products.php';
    require_once ROOT . 'app/models/product-variants.php';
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

    $productIds = [];
    $variantIds = [];

    foreach (array_keys($cart) as $cartKey) {
        $parsed = parseCartKey($cartKey);
        if ($parsed === null) {
            continue;
        }
        $productIds[] = $parsed['product_id'];
        if ($parsed['variant_id'] > 0) {
            $variantIds[] = $parsed['variant_id'];
        }
    }

    $productsById = getPublishedProductsByIds($productIds);
    $variantsById = getActiveProductVariantsByIds($variantIds);

    $items        = [];
    $cleanedCart  = [];
    $itemsCount   = 0;
    $itemsTotal   = 0;
    $totalWeightG = 0;
    $hasWeight    = false;

    foreach ($cart as $cartKey => $quantity) {
        $parsed = parseCartKey($cartKey);
        if ($parsed === null) {
            continue;
        }

        $productId = $parsed['product_id'];
        $variantId = $parsed['variant_id'];

        if (!isset($productsById[$productId])) {
            continue;
        }

        $product            = $productsById[$productId];
        $productHasVariants = !empty($product['has_variants']);

        if ($variantId > 0) {
            if (!isset($variantsById[$variantId])) {
                continue;
            }
            $variant = $variantsById[$variantId];
            if ((int)$variant['product_id'] !== $productId) {
                continue;
            }

            $sku          = (string)$variant['sku'];
            $price        = (int)$variant['price'];
            $oldPrice     = $variant['old_price'] !== null ? (int)$variant['old_price'] : null;
            $weightG      = $variant['weight_g'] !== null
                ? (int)$variant['weight_g']
                : ($product['weight_g'] !== null ? (int)$product['weight_g'] : null);
            $variantLabel = formatVariantLabel((string)$variant['size_label'], (string)$variant['color_name']);
        } else {
            if ($productHasVariants) {
                continue;
            }

            $sku          = (string)$product['sku'];
            $price        = (int)$product['price'];
            $oldPrice     = $product['old_price'] !== null ? (int)$product['old_price'] : null;
            $weightG      = $product['weight_g'] !== null ? (int)$product['weight_g'] : null;
            $variantLabel = '';
        }

        $lineTotal = $price * $quantity;

        $cleanedCart[$cartKey] = $quantity;
        $itemsCount           += $quantity;
        $itemsTotal           += $lineTotal;

        if ($weightG !== null && $weightG > 0) {
            $totalWeightG += $weightG * $quantity;
            $hasWeight     = true;
        }

        $items[] = [
            'cart_key'      => $cartKey,
            'product_id'    => $productId,
            'variant_id'    => $variantId,
            'variant_label' => $variantLabel,
            'name'          => (string)$product['name'],
            'slug'          => (string)$product['slug'],
            'sku'           => $sku,
            'price'         => $price,
            'old_price'     => $oldPrice,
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
