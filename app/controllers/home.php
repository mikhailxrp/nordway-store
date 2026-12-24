<?php

/*
Контроллер главной страницы-витрины NORDWAY.
Принимает запрос → зовёт модели категорий и товаров → готовит данные для шаблона.
*/

require_once ROOT . 'config/catalog.php';
require_once ROOT . 'app/models/categories.php';
require_once ROOT . 'app/models/products.php';
require_once ROOT . 'config/journal.php';
require_once ROOT . 'app/models/posts.php';
require_once ROOT . 'app/services/kits.php';
require_once ROOT . 'app/services/images.php';
require_once ROOT . 'app/services/reviews.php';
require_once ROOT . 'app/helpers/reviews.php';

const HOME_CATEGORIES_LIMIT = 6;
const HOME_FEATURED_LIMIT   = 4;
const HOME_JOURNAL_LIMIT    = 2;

$categories = getHomeCategories(HOME_CATEGORIES_LIMIT);

foreach ($categories as &$category) {
    $category['cover'] = getImageVariant($category['cover_variants'], 'card');
}
unset($category);

$featuredProducts = attachProductRatings(getFeaturedProducts(HOME_FEATURED_LIMIT));

foreach ($featuredProducts as &$product) {
    $product['cover'] = getImageVariant($product['cover_variants'], 'card');

    $price    = (int)$product['price'];
    $oldPrice = $product['old_price'] !== null ? (int)$product['old_price'] : null;

    $product['discount_percent'] = ($oldPrice !== null && $oldPrice > $price)
        ? (int)round((1 - $price / $oldPrice) * 100)
        : 0;

    $metaParts = [];
    if ($product['volume_l'] !== null) {
        $metaParts[] = (int)$product['volume_l'] . ' л';
    }
    if ($product['weight_g'] !== null) {
        $metaParts[] = number_format((int)$product['weight_g'], 0, '', ' ') . ' г';
    }
    if ($product['duration_days'] !== '') {
        $metaParts[] = (string)$product['duration_days'];
    }
    if ($metaParts === []) {
        $metaParts[] = (string)$product['category_name'];
    }

    $product['meta_line'] = implode(' / ', $metaParts);
}
unset($product);

// «Собрано для приключений»: готовые экспертные комплекты (до 3).
$homeKits = getHomeKitCards();

// «Истории за горизонтом»: свежие статьи журнала.
$journalPosts = array_map(
    static fn(array $post): array => prepareJournalCard($post, 'card'),
    getPublishedJournalPosts(null, HOME_JOURNAL_LIMIT)
);

$plannerDurations = [
    3  => 'Выходные (2–3 дня)',
    7  => 'До 7 дней',
    14 => 'Экспедиция (8–14 дней)',
];

$plannerBudgets = [
    50000  => 'До 50 000 ₽',
    80000  => 'До 80 000 ₽',
    120000 => 'До 120 000 ₽',
];

renderTemplate('pages/home.tpl', [
    'categories'           => $categories,
    'featuredProducts'     => $featuredProducts,
    'homeKits'             => $homeKits,
    'journalPosts'         => $journalPosts,
    'plannerTripTypes'     => PRODUCT_PURPOSES,
    'plannerSeasons'       => PRODUCT_SEASONS,
    'plannerDurations'     => $plannerDurations,
    'plannerBudgets'       => $plannerBudgets,
    'plannerDefaultTrip'   => PLANNER_DEFAULT_TRIP_TYPE,
    'plannerDefaultSeason' => PLANNER_DEFAULT_SEASON,
    'plannerDefaultDays'   => PLANNER_DURATION_DEFAULT,
    'plannerDefaultBudget' => PLANNER_BUDGET_DEFAULT,
]);
