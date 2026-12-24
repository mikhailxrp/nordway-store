-- Сопутствующие товары, отмеченные вручную. Связь односторонняя.

CREATE TABLE product_related (
    product_id         INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    related_product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    sort_order         INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (product_id, related_product_id),
    CHECK (product_id <> related_product_id)
);

CREATE INDEX idx_product_related_related ON product_related(related_product_id);
