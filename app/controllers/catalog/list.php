<?php

require_once ROOT . 'config/catalog.php';
require_once ROOT . 'app/models/categories.php';
require_once ROOT . 'app/models/products.php';
require_once ROOT . 'app/services/images.php';
require_once ROOT . 'app/services/reviews.php';
require_once ROOT . 'app/helpers/reviews.php';
require_once ROOT . 'app/helpers/catalog.php';

$categories          = getCategoriesWithPublishedCount();
$totalPublishedCount = countPublishedProducts();
$activeCategory      = null;
$activeCategoryId    = null;

if ($categorySlug !== '') {
    $activeCategory = getCategoryBySlug($categorySlug);
    requireFound($activeCategory);
    $activeCategoryId = (int)$activeCategory['id'];
}

$bounds  = getPublishedPriceWeightBounds($activeCategoryId);
$filters = parseCatalogFilters($_GET, $bounds);
$sliders = buildCatalogSliders($bounds, $filters);

$queryFilters = [
    'category_id' => $activeCategoryId,
    'q'           => $filters['q'],
    'price_max'   => $filters['price_max'],
    'weight_max'  => $filters['weight_max'],
    'volume_max'  => $filters['volume_max'],
    'seasons'     => $filters['seasons'],
    'purposes'    => $filters['purposes'],
    'sort'        => $filters['sort'],
];

$totalFound = countFilteredPublishedProducts($queryFilters);
$totalPages = max(1, (int)ceil($totalFound / CATALOG_PER_PAGE));

if ($filters['page'] > $totalPages) {
    abort404();
}

$offset   = ($filters['page'] - 1) * CATALOG_PER_PAGE;
$products = attachProductRatings(findPublishedProducts($queryFilters, CATALOG_PER_PAGE, $offset));

foreach ($products as &$product) {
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

$hasActiveFilters = hasActiveCatalogFilters($filters);
$resetUrl         = buildCatalogUrl($categorySlug);
$allCategoriesUrl = buildCatalogUrl('', $filters);

foreach ($categories as &$category) {
    $category['url'] = buildCatalogUrl((string)$category['slug'], $filters);
}
unset($category);

$chips        = buildCatalogChips($categorySlug, $filters);
$pagination   = buildCatalogPagination($filters['page'], $totalPages, $categorySlug, $filters);
$canonicalUrl = ($hasActiveFilters || $filters['sort'] !== 'new' || $filters['page'] > 1)
    ? $resetUrl
    : null;

$categoryPublishedCount = $activeCategory !== null
    ? (int)($activeCategory['published_count'] ?? 0)
    : $totalPublishedCount;

if ($activeCategory !== null) {
    foreach ($categories as $cat) {
        if ((int)$cat['id'] === $activeCategoryId) {
            $categoryPublishedCount = (int)$cat['published_count'];
            break;
        }
    }
}

$searchQuery        = (string)$filters['q'];
$clearSearchFilters = $filters;
$clearSearchFilters['q'] = '';
$clearSearchUrl     = buildCatalogUrl($categorySlug, $clearSearchFilters);

$isCategory = $activeCategory !== null;
if ($searchQuery !== '') {
    $catalogHeading   = 'Результаты по запросу «' . $searchQuery . '»';
    $catalogSubtitle  = $isCategory
        ? 'Поиск в категории «' . (string)$activeCategory['name'] . '».'
        : 'Поиск по каталогу снаряжения NORDWAY.';
    $catalogPageTitle = 'Поиск «' . $searchQuery . '» — Каталог — NORDWAY';
} else {
    $catalogHeading   = $isCategory ? (string)$activeCategory['name'] : 'Каталог снаряжения';
    $catalogSubtitle  = ($isCategory && $activeCategory['description'] !== '')
        ? (string)$activeCategory['description']
        : 'Снаряжение NORDWAY для треккинга, кемпинга и автономных маршрутов.';
    $catalogPageTitle = ($isCategory ? $activeCategory['name'] . ' — Каталог' : 'Каталог снаряжения') . ' — NORDWAY';
}

renderTemplate('pages/catalog/list.tpl', [
    'categories'             => $categories,
    'activeCategory'         => $activeCategory,
    'totalPublishedCount'    => $totalPublishedCount,
    'categoryPublishedCount' => $categoryPublishedCount,
    'allCategoriesUrl'       => $allCategoriesUrl,
    'products'               => $products,
    'totalFound'             => $totalFound,
    'countText'              => formatCatalogCount($totalFound),
    'filters'                => $filters,
    'searchQuery'            => $searchQuery,
    'catalogHeading'         => $catalogHeading,
    'catalogSubtitle'        => $catalogSubtitle,
    'catalogPageTitle'       => $catalogPageTitle,
    'clearSearchUrl'         => $clearSearchUrl,
    'hasActiveFilters'       => $hasActiveFilters,
    'sliders'                => $sliders,
    'seasonsList'            => PRODUCT_SEASONS,
    'purposesList'           => PRODUCT_PURPOSES,
    'sortsList'              => CATALOG_SORTS,
    'chips'                  => $chips,
    'resetUrl'               => $resetUrl,
    'pagination'             => $pagination,
    'canonicalUrl'           => $canonicalUrl,
]);
