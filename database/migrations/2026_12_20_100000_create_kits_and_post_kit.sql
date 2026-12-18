-- Готовые экспертные комплекты экипировки и их привязка к статьям журнала.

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

CREATE INDEX idx_kits_status_order ON kits(status, sort_order);
CREATE INDEX idx_kits_image ON kits(image_file_id);

CREATE TABLE kit_products (
    kit_id     INTEGER NOT NULL REFERENCES kits(id) ON DELETE CASCADE,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    sort_order INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (kit_id, product_id)
);

CREATE INDEX idx_kit_products_product ON kit_products(product_id);

ALTER TABLE posts ADD COLUMN kit_id INTEGER REFERENCES kits(id) ON DELETE SET NULL;

CREATE INDEX idx_posts_kit ON posts(kit_id);
