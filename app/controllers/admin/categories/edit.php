<?php

require_once ROOT . 'app/models/categories.php';
require_once ROOT . 'app/validators/CategoryValidator.php';

$category = getCategoryById($categoryId);
requireFound($category);

$errors = [];
$input  = [
    'name'        => (string)$category['name'],
    'slug'        => (string)$category['slug'],
    'description' => (string)$category['description'],
    'sort_order'  => (string)$category['sort_order'],
];

if (isPost()) {
    if (!verifyCsrfToken($_POST['_csrf'] ?? '')) {
        abort404();
    }

    $input = [
        'name'        => trim((string)($_POST['name'] ?? '')),
        'slug'        => mb_strtolower(trim((string)($_POST['slug'] ?? ''))),
        'description' => postText('description'),
        'sort_order'  => trim((string)($_POST['sort_order'] ?? '0')),
    ];

    $isSlugTaken = $input['slug'] !== '' && isCategorySlugTaken($input['slug'], $categoryId);
    $errors      = validateCategoryData($input, $isSlugTaken);

    if (empty($errors)) {
        $slug = $input['slug'] !== '' ? $input['slug'] : (string)$category['slug'];

        updateCategory($categoryId, [
            'name'        => $input['name'],
            'slug'        => $slug,
            'description' => $input['description'],
            'sort_order'  => $input['sort_order'] === '' ? 0 : (int)$input['sort_order'],
        ]);

        setFlash('success', 'Категория сохранена');
        redirectTo('admin/categories');
    }
}

renderTemplate('admin/pages/categories/form.tpl', [
    'category' => $category,
    'input'    => $input,
    'errors'   => $errors,
]);
