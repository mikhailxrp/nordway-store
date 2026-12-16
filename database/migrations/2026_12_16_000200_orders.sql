-- Таблицы заказов: orders и order_items.

CREATE TABLE orders (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    number           TEXT    NOT NULL UNIQUE,
    customer_name    TEXT    NOT NULL,
    phone            TEXT    NOT NULL,
    email            TEXT    NOT NULL,
    delivery_method  TEXT    NOT NULL,
    delivery_address TEXT    NOT NULL DEFAULT '',
    payment_method   TEXT    NOT NULL,
    comment          TEXT    NOT NULL DEFAULT '',
    status           TEXT    NOT NULL DEFAULT 'new'
                     CHECK (status IN ('new', 'processing', 'shipped', 'completed', 'cancelled')),
    items_total      INTEGER NOT NULL,
    delivery_price   INTEGER NOT NULL,
    total            INTEGER NOT NULL,
    created_at       TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at       TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_orders_created_at ON orders(created_at);

CREATE TABLE order_items (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id   INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    product_id INTEGER REFERENCES products(id) ON DELETE SET NULL,
    name       TEXT    NOT NULL,
    sku        TEXT    NOT NULL,
    price      INTEGER NOT NULL,
    quantity   INTEGER NOT NULL,
    weight_g   INTEGER
);

CREATE INDEX idx_order_items_order ON order_items(order_id);
