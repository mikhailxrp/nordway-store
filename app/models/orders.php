<?php

/*
Модель заказов (orders, order_items).
Только SQL через PDO с именованными параметрами.
*/

require_once ROOT . 'config/shop.php';
require_once ROOT . 'app/models/products.php';
require_once ROOT . 'app/models/product-variants.php';

/*
Создаёт заказ и все его позиции в одной транзакции.
Цены, названия, артикулы, подписи вариантов и вес берутся напрямую из БД;
стоимость доставки — из SHOP_DELIVERY_METHODS.
$cartQuantities — массив ["productId:variantId" => quantity] (или [product_id => quantity]).
*/
function createOrder(array $orderData, array $cartQuantities): array
{
    $deliveryMethod = (string)$orderData['delivery_method'];
    $deliveryConfig = SHOP_DELIVERY_METHODS[$deliveryMethod] ?? null;

    if ($deliveryConfig === null) {
        throw new \InvalidArgumentException('Unknown delivery method: ' . $deliveryMethod);
    }

    $pdo = getDB();
    $pdo->beginTransaction();

    try {
        $parsedEntries = [];
        $productIds    = [];
        $variantIds    = [];

        foreach ($cartQuantities as $rawKey => $quantity) {
            $keyStr = trim((string)$rawKey);
            $qty    = max(1, min(10, (int)$quantity));

            if (preg_match('/^(\d+):(\d+)$/', $keyStr, $matches)) {
                $pid = (int)$matches[1];
                $vid = (int)$matches[2];
            } elseif (preg_match('/^\d+$/', $keyStr)) {
                $pid = (int)$keyStr;
                $vid = 0;
            } else {
                continue;
            }

            if ($pid <= 0) {
                continue;
            }

            $parsedEntries[] = ['product_id' => $pid, 'variant_id' => $vid, 'quantity' => $qty];
            $productIds[]    = $pid;
            if ($vid > 0) {
                $variantIds[] = $vid;
            }
        }

        $productsById = getPublishedProductsByIds($productIds);
        $variantsById = getActiveProductVariantsByIds($variantIds);
        $orderLines   = [];
        $itemsTotal   = 0;

        foreach ($parsedEntries as $entry) {
            $productId = $entry['product_id'];
            $variantId = $entry['variant_id'];
            $qty       = $entry['quantity'];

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

                $price        = (int)$variant['price'];
                $sku          = (string)$variant['sku'];
                $weightG      = $variant['weight_g'] !== null
                    ? (int)$variant['weight_g']
                    : ($product['weight_g'] !== null ? (int)$product['weight_g'] : null);
                $variantLabel = formatVariantLabel((string)$variant['size_label'], (string)$variant['color_name']);
                $storedVarId  = $variantId;
            } else {
                if ($productHasVariants) {
                    continue;
                }

                $price        = (int)$product['price'];
                $sku          = (string)$product['sku'];
                $weightG      = $product['weight_g'] !== null ? (int)$product['weight_g'] : null;
                $variantLabel = '';
                $storedVarId  = null;
            }

            $lineTotal    = $price * $qty;
            $itemsTotal  += $lineTotal;
            $orderLines[] = [
                'product_id'    => $productId,
                'variant_id'    => $storedVarId,
                'variant_label' => $variantLabel,
                'name'          => (string)$product['name'],
                'sku'           => $sku,
                'price'         => $price,
                'quantity'      => $qty,
                'weight_g'      => $weightG,
            ];
        }

        if ($orderLines === []) {
            throw new \RuntimeException('No published products available for order.');
        }

        $deliveryPrice = (int)$deliveryConfig['price'];
        $total         = $itemsTotal + $deliveryPrice;
        $tempNumber    = 'TMP-' . bin2hex(random_bytes(8));
        $userId        = isset($orderData['user_id']) && (int)$orderData['user_id'] > 0
            ? (int)$orderData['user_id']
            : null;

        $orderStmt = $pdo->prepare(
            'INSERT INTO orders (
                number, user_id, customer_name, phone, email,
                delivery_method, delivery_address, payment_method, comment,
                status, items_total, delivery_price, total,
                created_at, updated_at
             ) VALUES (
                :number, :user_id, :customer_name, :phone, :email,
                :delivery_method, :delivery_address, :payment_method, :comment,
                :status, :items_total, :delivery_price, :total,
                datetime(\'now\'), datetime(\'now\')
             )'
        );

        $orderStmt->bindValue(':number', $tempNumber);
        $orderStmt->bindValue(':user_id', $userId, $userId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $orderStmt->bindValue(':customer_name', (string)$orderData['customer_name']);
        $orderStmt->bindValue(':phone', (string)$orderData['phone']);
        $orderStmt->bindValue(':email', (string)$orderData['email']);
        $orderStmt->bindValue(':delivery_method', $deliveryMethod);
        $orderStmt->bindValue(':delivery_address', (string)$orderData['delivery_address']);
        $orderStmt->bindValue(':payment_method', (string)$orderData['payment_method']);
        $orderStmt->bindValue(':comment', (string)$orderData['comment']);
        $orderStmt->bindValue(':status', 'new');
        $orderStmt->bindValue(':items_total', $itemsTotal, PDO::PARAM_INT);
        $orderStmt->bindValue(':delivery_price', $deliveryPrice, PDO::PARAM_INT);
        $orderStmt->bindValue(':total', $total, PDO::PARAM_INT);
        $orderStmt->execute();

        $orderId = (int)$pdo->lastInsertId();
        $number  = sprintf('NW-%s-%05d', date('ymd'), $orderId);

        $numStmt = $pdo->prepare('UPDATE orders SET number = :number WHERE id = :id');
        $numStmt->bindValue(':number', $number);
        $numStmt->bindValue(':id', $orderId, PDO::PARAM_INT);
        $numStmt->execute();

        $itemStmt = $pdo->prepare(
            'INSERT INTO order_items (
                order_id, product_id, variant_id, variant_label, name, sku, price, quantity, weight_g
             ) VALUES (
                :order_id, :product_id, :variant_id, :variant_label, :name, :sku, :price, :quantity, :weight_g
             )'
        );

        foreach ($orderLines as $line) {
            $itemStmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
            $itemStmt->bindValue(':product_id', $line['product_id'], PDO::PARAM_INT);
            $itemStmt->bindValue(
                ':variant_id',
                $line['variant_id'],
                $line['variant_id'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT
            );
            $itemStmt->bindValue(':variant_label', $line['variant_label']);
            $itemStmt->bindValue(':name', $line['name']);
            $itemStmt->bindValue(':sku', $line['sku']);
            $itemStmt->bindValue(':price', $line['price'], PDO::PARAM_INT);
            $itemStmt->bindValue(':quantity', $line['quantity'], PDO::PARAM_INT);
            $itemStmt->bindValue(':weight_g', $line['weight_g'], $line['weight_g'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $itemStmt->execute();
        }

        $pdo->commit();

        return [
            'id'              => $orderId,
            'number'          => $number,
            'items_total'     => $itemsTotal,
            'delivery_price'  => $deliveryPrice,
            'total'           => $total,
            'delivery_method' => $deliveryMethod,
            'payment_method'  => (string)$orderData['payment_method'],
        ];
    } catch (\Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function getAllOrders(): array
{
    $pdo  = getDB();
    $stmt = $pdo->query(
        'SELECT orders.id, orders.number, orders.customer_name, orders.phone, orders.email,
                orders.delivery_method, orders.payment_method, orders.status,
                orders.items_total, orders.delivery_price, orders.total,
                orders.created_at, orders.updated_at,
                (
                    SELECT COALESCE(SUM(order_items.quantity), 0)
                    FROM order_items
                    WHERE order_items.order_id = orders.id
                ) AS items_count
         FROM orders
         ORDER BY orders.created_at DESC, orders.id DESC'
    );

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getOrderById(int $id): array|false
{
    $pdo  = getDB();
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = :id LIMIT 1');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getOrdersByUserId(int $userId): array
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT orders.id, orders.number, orders.status,
                orders.items_total, orders.delivery_price, orders.total,
                orders.created_at, orders.updated_at,
                (
                    SELECT COALESCE(SUM(order_items.quantity), 0)
                    FROM order_items
                    WHERE order_items.order_id = orders.id
                ) AS items_count
         FROM orders
         WHERE orders.user_id = :user_id
         ORDER BY orders.created_at DESC, orders.id DESC'
    );
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getUserOrderByNumber(int $userId, string $number): array|false
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT * FROM orders WHERE user_id = :user_id AND number = :number LIMIT 1'
    );
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->bindValue(':number', $number);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getOrderItems(int $orderId): array
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT order_items.id, order_items.order_id, order_items.product_id,
                order_items.variant_id, order_items.variant_label,
                order_items.name, order_items.sku, order_items.price,
                order_items.quantity, order_items.weight_g,
                products.slug AS product_slug,
                products.is_published AS product_is_published,
                (
                    SELECT files.variants
                    FROM product_images
                    INNER JOIN files ON files.id = product_images.file_id
                    WHERE product_images.product_id = order_items.product_id
                    ORDER BY product_images.sort_order ASC, product_images.id ASC
                    LIMIT 1
                ) AS cover_variants
         FROM order_items
         LEFT JOIN products ON products.id = order_items.product_id
         WHERE order_items.order_id = :order_id
         ORDER BY order_items.id ASC'
    );
    $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/*
Возвращает true, если статус действительно изменился. Проверка в самом UPDATE,
поэтому из двух одновременных запросов true получит только один.
*/
function updateOrderStatus(int $id, string $status): bool
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'UPDATE orders
         SET status = :status,
             updated_at = datetime(\'now\')
         WHERE id = :id AND status <> :current_status'
    );
    $stmt->bindValue(':status', $status);
    $stmt->bindValue(':current_status', $status);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->rowCount() > 0;
}

/*
Сводка по заказам покупателя для карточки в кабинете:
число заказов и сумма без отменённых.
*/
function getUserOrderStats(int $userId): array
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS orders_count,
                COALESCE(SUM(CASE WHEN status <> \'cancelled\' THEN total ELSE 0 END), 0) AS total_spent
         FROM orders
         WHERE user_id = :user_id'
    );
    $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    return [
        'orders_count' => (int)($row['orders_count'] ?? 0),
        'total_spent'  => (int)($row['total_spent'] ?? 0),
    ];
}
