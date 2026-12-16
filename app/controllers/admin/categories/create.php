<?php

require_once ROOT . 'app/models/categories.php';
require_once ROOT . 'app/validators/CategoryValidator.php';

$errors = [];
$input  = [
    'name'        => '',
    'slug'        => '',
    'description' => '',
    'sort_order'  => '0',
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

    $isSlugTaken = $input['slug'] !== '' && isCategorySlugTaken($input['slug']);
    $errors      = validateCategoryData($input, $isSlugTaken);

    if (empty($errors)) {
        $slug = $input['slug'] !== ''
            ? $input['slug']
            : makeUniqueCategorySlug(generateCategorySlug($input['name']));

        createCategory([
            'name'        => $input['name'],
            'slug'        => $slug,
            'description' => $input['description'],
            'sort_order'  => $input['sort_order'] === '' ? 0 : (int)$input['sort_order'],
        ]);

        setFlash('success', 'Категория создана');
        redirectTo('admin/categories');
    }
}

renderTemplate('admin/pages/categories/form.tpl', [
    'category' => null,
    'input'    => $input,
    'errors'   => $errors,
]);
