-- Обязательные категории для умного планировщика экипировки по типу путешествия и сезону.

CREATE TABLE planner_rules (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL REFERENCES categories(id) ON DELETE CASCADE,
    trip_type   TEXT    NOT NULL CHECK (trip_type IN ('trekking', 'camping', 'mountain', 'roadtrip')),
    season      TEXT    NOT NULL CHECK (season IN ('spring', 'summer', 'autumn', 'winter')),
    created_at  TEXT    NOT NULL DEFAULT (datetime('now')),
    UNIQUE (category_id, trip_type, season)
);

CREATE INDEX idx_planner_rules_trip_season ON planner_rules(trip_type, season);
CREATE INDEX idx_planner_rules_category ON planner_rules(category_id);
