-- Список сравнения покупателя: до 4 товаров в порядке добавления.

CREATE TABLE user_compare_items (
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    sort_order INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (user_id, product_id)
);

CREATE INDEX idx_user_compare_items_product ON user_compare_items(product_id);
