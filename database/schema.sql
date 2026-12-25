-- Фактическая структура базы storage/database/database.sqlite.
--
-- Файл машинный: его выгружает php bin/dump-schema.php.
-- Руками не правится и миграцией не является — схему меняют
-- только файлы из database/migrations/.
--
-- Описание таблиц и смысл колонок — .docs/app/database-schema.md

CREATE TABLE categories (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT    NOT NULL,
    slug        TEXT    NOT NULL UNIQUE,
    description TEXT    NOT NULL DEFAULT '',
    sort_order  INTEGER NOT NULL DEFAULT 0,
    created_at  TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at  TEXT    NOT NULL DEFAULT (datetime('now'))
    , image_file_id INTEGER REFERENCES files(id) ON DELETE SET NULL);

CREATE INDEX idx_categories_image ON categories(image_file_id);

CREATE TABLE files (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    module        TEXT    NOT NULL,
    preset        TEXT    NOT NULL DEFAULT '',
    original_name TEXT    NOT NULL DEFAULT '',
    mime_type     TEXT    NOT NULL,
    stored_bytes  INTEGER NOT NULL DEFAULT 0,
    variants      TEXT    NOT NULL DEFAULT '{}',
    uploaded_by   INTEGER REFERENCES users(id) ON DELETE SET NULL,
    created_at    TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX idx_files_module ON files(module, created_at);

CREATE TABLE kit_products (
    kit_id     INTEGER NOT NULL REFERENCES kits(id) ON DELETE CASCADE,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    sort_order INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (kit_id, product_id)
);

CREATE INDEX idx_kit_products_product ON kit_products(product_id);

CREATE TABLE kits (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    slug          TEXT    NOT NULL UNIQUE,
    title         TEXT    NOT NULL,
    description   TEXT    NOT NULL DEFAULT '',
    badge         TEXT    NOT NULL DEFAULT '',
    trip_type     TEXT    NOT NULL CHECK (trip_type IN ('trekking', 'camping', 'mountain', 'roadtrip')),
    season        TEXT    NOT NULL CHECK (season IN ('spring', 'summer', 'autumn', 'winter')),
    experience    TEXT    NOT NULL DEFAULT 'amateur' CHECK (experience IN ('beginner', 'amateur', 'pro')),
    duration      INTEGER NOT NULL,
    people        TEXT    NOT NULL,
    budget        INTEGER NOT NULL,
    image_file_id INTEGER REFERENCES files(id) ON DELETE SET NULL,
    status        TEXT    NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'published')),
    sort_order    INTEGER NOT NULL DEFAULT 0,
    created_at    TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at    TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX idx_kits_image ON kits(image_file_id);

CREATE INDEX idx_kits_status_order ON kits(status, sort_order);

CREATE TABLE login_attempts (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    email      TEXT    NOT NULL,
    ip         TEXT    NOT NULL,
    created_at TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX idx_login_attempts_lookup ON login_attempts(email, ip, created_at);

CREATE TABLE order_items (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id   INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    product_id INTEGER REFERENCES products(id) ON DELETE SET NULL,
    name       TEXT    NOT NULL,
    sku        TEXT    NOT NULL,
    price      INTEGER NOT NULL,
    quantity   INTEGER NOT NULL,
    weight_g   INTEGER
    , variant_id INTEGER REFERENCES product_variants(id) ON DELETE SET NULL, variant_label TEXT NOT NULL DEFAULT '');

CREATE INDEX idx_order_items_order ON order_items(order_id);

CREATE INDEX idx_order_items_product ON order_items(product_id);

CREATE INDEX idx_order_items_variant ON order_items(variant_id);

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
    , user_id INTEGER REFERENCES users(id) ON DELETE SET NULL);

CREATE INDEX idx_orders_created_at ON orders(created_at);

CREATE INDEX idx_orders_status ON orders(status);

CREATE INDEX idx_orders_user ON orders(user_id);

CREATE TABLE pages (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    title         TEXT    NOT NULL,
    slug          TEXT    NOT NULL UNIQUE,
    excerpt       TEXT    NOT NULL DEFAULT '',
    content       TEXT    NOT NULL DEFAULT '',
    status        TEXT    NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'published')),
    position      INTEGER NOT NULL DEFAULT 1,
    cover_file_id INTEGER REFERENCES files(id) ON DELETE SET NULL,
    created_at    TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at    TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX idx_pages_status ON pages(status, position);

CREATE TABLE password_resets (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    token_hash TEXT    NOT NULL UNIQUE,
    expires_at TEXT    NOT NULL,
    used_at    TEXT    NOT NULL DEFAULT '',
    created_at TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX idx_password_resets_user ON password_resets(user_id);

CREATE TABLE planner_rules (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL REFERENCES categories(id) ON DELETE CASCADE,
    trip_type   TEXT    NOT NULL CHECK (trip_type IN ('trekking', 'camping', 'mountain', 'roadtrip')),
    season      TEXT    NOT NULL CHECK (season IN ('spring', 'summer', 'autumn', 'winter')),
    created_at  TEXT    NOT NULL DEFAULT (datetime('now')),
    UNIQUE (category_id, trip_type, season)
);

CREATE INDEX idx_planner_rules_category ON planner_rules(category_id);

CREATE INDEX idx_planner_rules_trip_season ON planner_rules(trip_type, season);

CREATE TABLE post_products (
    post_id    INTEGER NOT NULL REFERENCES posts(id) ON DELETE CASCADE,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    sort_order INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (post_id, product_id)
);

CREATE INDEX idx_post_products_product ON post_products(product_id);

CREATE TABLE posts (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    title         TEXT    NOT NULL,
    slug          TEXT    NOT NULL UNIQUE,
    excerpt       TEXT    NOT NULL DEFAULT '',
    content       TEXT    NOT NULL DEFAULT '',
    status        TEXT    NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'published')),
    position      INTEGER NOT NULL DEFAULT 1,
    cover_file_id INTEGER REFERENCES files(id) ON DELETE SET NULL,
    created_at    TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at    TEXT    NOT NULL DEFAULT (datetime('now'))
    , rubric TEXT NOT NULL DEFAULT 'tips' CHECK (rubric IN ('routes', 'tips', 'gear')), trip_type TEXT NOT NULL DEFAULT '', kit_id INTEGER REFERENCES kits(id) ON DELETE SET NULL);

CREATE INDEX idx_posts_kit ON posts(kit_id);

CREATE INDEX idx_posts_rubric ON posts(status, rubric);

CREATE INDEX idx_posts_status ON posts(status, position);

CREATE TABLE product_images (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    file_id    INTEGER REFERENCES files(id) ON DELETE SET NULL,
    sort_order INTEGER NOT NULL DEFAULT 0
);

CREATE INDEX idx_product_images_file ON product_images(file_id);

CREATE INDEX idx_product_images_product ON product_images(product_id, sort_order);

CREATE TABLE product_purposes (
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    purpose    TEXT    NOT NULL CHECK (purpose IN ('trekking', 'camping', 'mountain', 'roadtrip')),
    PRIMARY KEY (product_id, purpose)
);

CREATE INDEX idx_product_purposes_purpose ON product_purposes(purpose);

CREATE TABLE product_related (
    product_id         INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    related_product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    sort_order         INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (product_id, related_product_id),
    CHECK (product_id <> related_product_id)
);

CREATE INDEX idx_product_related_related ON product_related(related_product_id);

CREATE TABLE product_reviews (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id  INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    rating      INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
    author_name TEXT    NOT NULL,
    body        TEXT    NOT NULL,
    status      TEXT    NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'approved', 'rejected')),
    created_at  TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at  TEXT    NOT NULL DEFAULT (datetime('now')),
    UNIQUE (product_id, user_id)
);

CREATE INDEX idx_product_reviews_product_status ON product_reviews(product_id, status, created_at);

CREATE INDEX idx_product_reviews_status ON product_reviews(status, created_at);

CREATE INDEX idx_product_reviews_user ON product_reviews(user_id);

CREATE TABLE product_seasons (
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    season     TEXT    NOT NULL CHECK (season IN ('spring', 'summer', 'autumn', 'winter')),
    PRIMARY KEY (product_id, season)
);

CREATE INDEX idx_product_seasons_season ON product_seasons(season);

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
    , is_featured INTEGER NOT NULL DEFAULT 0 CHECK (is_featured IN (0, 1)));

CREATE INDEX idx_products_category ON products(category_id);

CREATE INDEX idx_products_featured ON products(is_featured, is_published);

CREATE INDEX idx_products_published ON products(is_published);

CREATE TABLE saved_trip_items (
    trip_id       INTEGER NOT NULL REFERENCES saved_trips(id) ON DELETE CASCADE,
    product_id    INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    already_owned INTEGER NOT NULL DEFAULT 0 CHECK (already_owned IN (0, 1)),
    sort_order    INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (trip_id, product_id)
);

CREATE INDEX idx_saved_trip_items_product ON saved_trip_items(product_id);

CREATE TABLE saved_trips (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    kit_id     INTEGER REFERENCES kits(id) ON DELETE SET NULL,
    title      TEXT    NOT NULL,
    notes      TEXT    NOT NULL DEFAULT '',
    trip_type  TEXT    NOT NULL CHECK (trip_type IN ('trekking', 'camping', 'mountain', 'roadtrip')),
    season     TEXT    NOT NULL CHECK (season IN ('spring', 'summer', 'autumn', 'winter')),
    experience TEXT    NOT NULL DEFAULT 'amateur' CHECK (experience IN ('beginner', 'amateur', 'pro')),
    duration   INTEGER NOT NULL,
    people     TEXT    NOT NULL,
    budget     INTEGER NOT NULL,
    created_at TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX idx_saved_trips_kit ON saved_trips(kit_id);

CREATE INDEX idx_saved_trips_user_updated ON saved_trips(user_id, updated_at);

CREATE TABLE schema_migrations (
    filename   TEXT PRIMARY KEY,
    checksum   TEXT NOT NULL DEFAULT '',
    applied_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE settings (
    key        TEXT PRIMARY KEY,
    value      TEXT NOT NULL DEFAULT '',
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE user_compare_items (
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    sort_order INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (user_id, product_id)
);

CREATE INDEX idx_user_compare_items_product ON user_compare_items(product_id);

CREATE TABLE user_favorites (
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    created_at TEXT    NOT NULL DEFAULT (datetime('now')),
    PRIMARY KEY (user_id, product_id)
);

CREATE INDEX idx_user_favorites_product ON user_favorites(product_id);

CREATE INDEX idx_user_favorites_user_created ON user_favorites(user_id, created_at);

CREATE TABLE users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    email         TEXT    NOT NULL UNIQUE,
    password_hash TEXT    NOT NULL,
    role          TEXT    NOT NULL DEFAULT 'admin' CHECK (role IN ('admin', 'user')),
    created_at    TEXT    NOT NULL DEFAULT (datetime('now')),
    updated_at    TEXT    NOT NULL DEFAULT (datetime('now'))
    , name TEXT NOT NULL DEFAULT '', phone TEXT NOT NULL DEFAULT '', delivery_address TEXT NOT NULL DEFAULT '');

