-- Отзывы покупателей о товарах: один отзыв на товар, на сайте видны только одобренные.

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

-- Проверка «покупатель заказывал этот товар».
CREATE INDEX idx_order_items_product ON order_items(product_id);
