<?php

/*
Список статей журнала в админке: обложка, рубрика, статус, число товаров.
*/

require_once ROOT . 'config/journal.php';
require ROOT . 'app/models/posts.php';
require_once ROOT . 'app/services/images.php';

$posts = getAllPosts();

foreach ($posts as &$post) {
    $post['cover'] = getImageVariant($post['cover_variants'] ?? null, 'thumb');
}
unset($post);

renderTemplate('admin/pages/blog/list.tpl', [
    'posts'   => $posts,
    'rubrics' => POST_RUBRICS,
    'success' => getFlash('success'),
    'error'   => getFlash('error'),
]);
