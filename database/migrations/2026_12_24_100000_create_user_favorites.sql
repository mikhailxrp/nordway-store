-- Избранное покупателя: товары, отложенные в аккаунт.

CREATE TABLE user_favorites (
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    created_at TEXT    NOT NULL DEFAULT (datetime('now')),
    PRIMARY KEY (user_id, product_id)
);

CREATE INDEX idx_user_favorites_user_created ON user_favorites(user_id, created_at);
CREATE INDEX idx_user_favorites_product ON user_favorites(product_id);
