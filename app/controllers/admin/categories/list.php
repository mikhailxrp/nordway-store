<?php

require_once ROOT . 'app/models/categories.php';
require_once ROOT . 'app/services/images.php';

$categories = getAllCategoriesWithProductCount();

foreach ($categories as &$category) {
    $category['cover'] = getImageVariant($category['cover_variants'], 'thumb');
}
unset($category);

renderTemplate('admin/pages/categories/list.tpl', [
    'categories' => $categories,
    'success'    => getFlash('success'),
    'error'      => getFlash('error'),
]);
