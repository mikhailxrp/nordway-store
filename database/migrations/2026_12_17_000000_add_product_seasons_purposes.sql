-- Признаки товаров для фильтрации каталога и планировщика: сезонность и назначение.

CREATE TABLE product_seasons (
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    season     TEXT    NOT NULL CHECK (season IN ('spring', 'summer', 'autumn', 'winter')),
    PRIMARY KEY (product_id, season)
);

CREATE INDEX idx_product_seasons_season ON product_seasons(season);

CREATE TABLE product_purposes (
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    purpose    TEXT    NOT NULL CHECK (purpose IN ('trekking', 'camping', 'mountain', 'roadtrip')),
    PRIMARY KEY (product_id, purpose)
);

CREATE INDEX idx_product_purposes_purpose ON product_purposes(purpose);
