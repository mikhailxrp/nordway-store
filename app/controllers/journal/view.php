<?php

/*
Страница статьи: /journal/{slug}. Черновик или неизвестный slug — 404.
Справа — товары статьи (только опубликованные) и переход в планировщик
с типом похода статьи; внизу — «Читайте также» (2 статьи, сначала той же рубрики).
$postSlug задан под-роутером app/controllers/journal/index.php.
*/

require_once ROOT . 'config/journal.php';
require_once ROOT . 'app/models/posts.php';
require_once ROOT . 'app/services/kits.php';
require_once ROOT . 'app/services/images.php';

$post = getPublishedPostBySlug($postSlug);
requireFound($post);

$article = prepareJournalCard($post, 'full');

$products = [];
foreach (getPublishedPostProducts((int)$post['id']) as $product) {
    $product['cover'] = getImageVariant($product['cover_variants'] ?? null, 'thumb');
    $product['url']   = HOST . 'product/' . rawurlencode((string)$product['slug']);
    $products[]       = $product;
}

$tripType   = (string)$post['trip_type'];
$plannerUrl = array_key_exists($tripType, PRODUCT_PURPOSES)
    ? HOST . 'planner?trip_type=' . rawurlencode($tripType)
    : HOST . 'planner';

$articleKit = getArticleKitCard(isset($post['kit_id']) ? (int)$post['kit_id'] : null);

$relatedPosts = array_map(
    static fn(array $related): array => prepareJournalCard($related, 'card'),
    getRelatedJournalPosts((int)$post['id'], (string)$post['rubric'], 2)
);

renderTemplate('pages/journal/view.tpl', [
    'article'      => $article,
    'articleHtml'  => renderArticleText((string)$post['content']),
    'products'     => $products,
    'plannerUrl'   => $plannerUrl,
    'tripLabel'    => (string)(PRODUCT_PURPOSES[$tripType] ?? ''),
    'articleKit'   => $articleKit,
    'relatedPosts' => $relatedPosts,
]);
