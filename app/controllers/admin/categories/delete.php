<?php

require_once ROOT . 'app/models/categories.php';
require_once ROOT . 'app/services/images.php';

if (!isPost() || !verifyCsrfToken($_POST['_csrf'] ?? '')) {
    abort404();
}

$category = getCategoryById($categoryId);
requireFound($category);

$productsCount = countCategoryProducts($categoryId);

if ($productsCount > 0) {
    $word = pluralRu($productsCount, 'товар', 'товара', 'товаров');
    setFlash(
        'error',
        'Нельзя удалить категорию «' . $category['name'] . '»: к ней привязано ' . $productsCount . ' ' . $word . '.'
    );
    redirectTo('admin/categories');
}

deleteCategory($categoryId);

if ((int)($category['image_file_id'] ?? 0) > 0) {
    deleteStoredImage((int)$category['image_file_id']);
}

setFlash('success', 'Категория удалена');
redirectTo('admin/categories');
