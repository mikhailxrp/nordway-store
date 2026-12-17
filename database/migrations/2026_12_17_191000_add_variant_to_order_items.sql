-- Вариант товара в позициях заказа (снимок подписи и ссылка ON DELETE SET NULL).

ALTER TABLE order_items ADD COLUMN variant_id INTEGER REFERENCES product_variants(id) ON DELETE SET NULL;
ALTER TABLE order_items ADD COLUMN variant_label TEXT NOT NULL DEFAULT '';

CREATE INDEX idx_order_items_variant ON order_items(variant_id);
