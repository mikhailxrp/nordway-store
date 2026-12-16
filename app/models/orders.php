<?php

/*
Модель заказов (orders, order_items).
Только SQL через PDO с именованными параметрами.
*/

require_once ROOT . 'config/shop.php';
require_once ROOT . 'app/models/products.php';

/*
Создаёт заказ и все его позиции в одной транзакции.
Цены, названия, артикулы и вес берутся напрямую из таблицы products;
стоимость доставки — из SHOP_DELIVERY_METHODS.
$cartQuantities — массив [product_id => quantity].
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
        $productsById = getPublishedProductsByIds(array_keys($cartQuantities));
        $orderLines   = [];
        $itemsTotal   = 0;

        foreach ($cartQuantities as $productId => $quantity) {
            $id  = (int)$productId;
            $qty = max(1, min(10, (int)$quantity));

            if (!isset($productsById[$id])) {
                continue;
            }

            $product   = $productsById[$id];
            $price     = (int)$product['price'];
            $lineTotal = $price * $qty;
            $weightG   = $product['weight_g'] !== null ? (int)$product['weight_g'] : null;

            $itemsTotal  += $lineTotal;
            $orderLines[] = [
                'product_id' => $id,
                'name'       => (string)$product['name'],
                'sku'        => (string)$product['sku'],
                'price'      => $price,
                'quantity'   => $qty,
                'weight_g'   => $weightG,
            ];
        }

        if ($orderLines === []) {
            throw new \RuntimeException('No published products available for order.');
        }

        $deliveryPrice = (int)$deliveryConfig['price'];
        $total         = $itemsTotal + $deliveryPrice;
        $tempNumber    = 'TMP-' . bin2hex(random_bytes(8));

        $orderStmt = $pdo->prepare(
            'INSERT INTO orders (
                number, customer_name, phone, email,
                delivery_method, delivery_address, payment_method, comment,
                status, items_total, delivery_price, total,
                created_at, updated_at
             ) VALUES (
                :number, :customer_name, :phone, :email,
                :delivery_method, :delivery_address, :payment_method, :comment,
                :status, :items_total, :delivery_price, :total,
                datetime(\'now\'), datetime(\'now\')
             )'
        );

        $orderStmt->bindValue(':number', $tempNumber);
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
                order_id, product_id, name, sku, price, quantity, weight_g
             ) VALUES (
                :order_id, :product_id, :name, :sku, :price, :quantity, :weight_g
             )'
        );

        foreach ($orderLines as $line) {
            $itemStmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
            $itemStmt->bindValue(':product_id', $line['product_id'], PDO::PARAM_INT);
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

function getOrderItems(int $orderId): array
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'SELECT order_items.id, order_items.order_id, order_items.product_id,
                order_items.name, order_items.sku, order_items.price,
                order_items.quantity, order_items.weight_g,
                products.slug AS product_slug,
                products.is_published AS product_is_published
         FROM order_items
         LEFT JOIN products ON products.id = order_items.product_id
         WHERE order_items.order_id = :order_id
         ORDER BY order_items.id ASC'
    );
    $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function updateOrderStatus(int $id, string $status): void
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'UPDATE orders
         SET status = :status,
             updated_at = datetime(\'now\')
         WHERE id = :id'
    );
    $stmt->bindValue(':status', $status);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
}
