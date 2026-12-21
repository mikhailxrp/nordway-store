-- Сохранённые проекты путешествий покупателей и их состав.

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

CREATE INDEX idx_saved_trips_user_updated ON saved_trips(user_id, updated_at);
CREATE INDEX idx_saved_trips_kit ON saved_trips(kit_id);

CREATE TABLE saved_trip_items (
    trip_id       INTEGER NOT NULL REFERENCES saved_trips(id) ON DELETE CASCADE,
    product_id    INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    already_owned INTEGER NOT NULL DEFAULT 0 CHECK (already_owned IN (0, 1)),
    sort_order    INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (trip_id, product_id)
);

CREATE INDEX idx_saved_trip_items_product ON saved_trip_items(product_id);
