<?php

require_once ROOT . 'app/models/categories.php';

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
setFlash('success', 'Категория удалена');
redirectTo('admin/categories');
