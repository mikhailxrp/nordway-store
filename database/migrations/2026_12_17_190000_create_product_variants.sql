-- Варианты (модификации) товаров по объёму/размеру и цвету.

CREATE TABLE product_variants (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    size_label TEXT    NOT NULL DEFAULT '',
    color_name TEXT    NOT NULL DEFAULT '',
    color_hex  TEXT    NOT NULL DEFAULT '',
    sku        TEXT    NOT NULL UNIQUE,
    price      INTEGER NOT NULL,
    old_price  INTEGER,
    weight_g   INTEGER,
    volume_l   INTEGER,
    is_active  INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
    sort_order INTEGER NOT NULL DEFAULT 0,
    created_at TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT    NOT NULL DEFAULT (datetime('now')),
    UNIQUE (product_id, size_label, color_name)
);

CREATE INDEX idx_product_variants_product_active ON product_variants(product_id, is_active, sort_order);
