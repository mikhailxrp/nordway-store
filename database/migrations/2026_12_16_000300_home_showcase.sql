-- Обложка категорий и отметка «Хит продаж» для главной страницы-витрины.

ALTER TABLE categories
    ADD COLUMN image_file_id INTEGER REFERENCES files(id) ON DELETE SET NULL;

ALTER TABLE products
    ADD COLUMN is_featured INTEGER NOT NULL DEFAULT 0 CHECK (is_featured IN (0, 1));

CREATE INDEX idx_categories_image ON categories(image_file_id);
CREATE INDEX idx_products_featured ON products(is_featured, is_published);
