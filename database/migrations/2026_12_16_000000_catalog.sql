-- Таблицы каталога: категории, товары и галерея изображений товаров.

CREATE TABLE categories (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT    NOT NULL,
    slug        TEXT    NOT NULL UNIQUE,
    description TEXT    NOT NULL DEFAULT '',
    sort_order  INTEGER NOT NULL DEFAULT 0,
    created_at  TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at  TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE products (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id       INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
    name              TEXT    NOT NULL,
    slug              TEXT    NOT NULL UNIQUE,
    sku               TEXT    NOT NULL UNIQUE,
    short_description TEXT    NOT NULL DEFAULT '',
    description       TEXT    NOT NULL DEFAULT '',
    price             INTEGER NOT NULL,
    old_price         INTEGER,
    weight_g          INTEGER,
    volume_l          INTEGER,
    material          TEXT    NOT NULL DEFAULT '',
    waterproof_mm     INTEGER,
    duration_days     TEXT    NOT NULL DEFAULT '',
    is_published      INTEGER NOT NULL DEFAULT 0 CHECK (is_published IN (0, 1)),
    created_at        TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at        TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_products_published ON products(is_published);

CREATE TABLE product_images (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    file_id    INTEGER REFERENCES files(id) ON DELETE SET NULL,
    sort_order INTEGER NOT NULL DEFAULT 0
);

CREATE INDEX idx_product_images_product ON product_images(product_id, sort_order);
CREATE INDEX idx_product_images_file ON product_images(file_id);
