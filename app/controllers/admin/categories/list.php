<?php

require_once ROOT . 'app/models/categories.php';

renderTemplate('admin/pages/categories/list.tpl', [
    'categories' => getAllCategoriesWithProductCount(),
    'success'    => getFlash('success'),
    'error'      => getFlash('error'),
]);
