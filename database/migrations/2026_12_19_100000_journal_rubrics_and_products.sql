-- Журнал NORDWAY: рубрика и тип похода у статьи, товары статьи.
ALTER TABLE posts ADD COLUMN rubric TEXT NOT NULL DEFAULT 'tips' CHECK (rubric IN ('routes', 'tips', 'gear'));
ALTER TABLE posts ADD COLUMN trip_type TEXT NOT NULL DEFAULT '';

CREATE INDEX idx_posts_rubric ON posts(status, rubric);

CREATE TABLE post_products (
    post_id    INTEGER NOT NULL REFERENCES posts(id) ON DELETE CASCADE,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    sort_order INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (post_id, product_id)
);

CREATE INDEX idx_post_products_product ON post_products(product_id);
